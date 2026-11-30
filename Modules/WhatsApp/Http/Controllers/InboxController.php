<?php

namespace Modules\WhatsApp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;
use Modules\WhatsApp\Services\GraphApiClient;
use Modules\WhatsApp\Services\WhatsAppAccess;

class InboxController extends Controller
{
    public function __construct(private readonly WhatsAppAccess $access) {}

    private function connection(): WhatsAppConnection
    {
        $businessId = (int) session('user.business_id');
        abort_unless($this->access->canAttend(auth()->user(), $businessId), 403);

        $connection = WhatsAppConnection::forBusiness($businessId)->first();
        abort_unless($connection !== null, 404, __('whatsapp::lang.not_configured'));
        abort_unless($this->access->canAttendConnection(auth()->user(), $connection), 403);

        return $connection;
    }

    private function conversation(WhatsAppConnection $connection, int $id): WhatsAppConversation
    {
        // Doble filtro (negocio + conexión) para evitar cruces por id.
        return WhatsAppConversation::forBusiness((int) $connection->business_id)
            ->where('connection_id', $connection->id)
            ->findOrFail($id);
    }

    public function index(Request $request)
    {
        $connection = $this->connection();
        $filter = in_array($request->query('filter'), ['attention', 'manual', 'mine'], true) ? $request->query('filter') : 'all';

        $conversations = WhatsAppConversation::forBusiness((int) $connection->business_id)
            ->where('connection_id', $connection->id)
            ->when($filter === 'attention', fn ($q) => $q->where('needs_attention', true))
            ->when($filter === 'manual', fn ($q) => $q->where('mode', WhatsAppConversation::MODE_MANUAL))
            ->when($filter === 'mine', fn ($q) => $q->where('assigned_user_id', auth()->id()))
            ->with('assignedUser:id,first_name,last_name')
            ->orderByDesc('needs_attention')
            ->orderByDesc('last_message_at')
            ->paginate(30)
            ->withQueryString();

        return view('whatsapp::inbox.index', compact('connection', 'conversations', 'filter'));
    }

    public function show(int $conversation)
    {
        $connection = $this->connection();
        $conversation = $this->conversation($connection, $conversation);

        $messages = WhatsAppMessage::forBusiness((int) $connection->business_id)
            ->where('conversation_id', $conversation->id)
            ->with('user:id,first_name,last_name')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->values();

        // Abrir la conversación la marca como leída por el equipo.
        if ($conversation->unread_count > 0) {
            $conversation->forceFill(['unread_count' => 0])->save();
        }

        $canReply = $conversation->isManual()
            && (int) $conversation->assigned_user_id === (int) auth()->id()
            && $conversation->withinServiceWindow();

        return view('whatsapp::inbox.show', compact('connection', 'conversation', 'messages', 'canReply'));
    }

    /** Toma manual: pausa el bot y descarta lo que el bot tenía pendiente. */
    public function take(int $conversation)
    {
        $connection = $this->connection();
        $conversation = $this->conversation($connection, $conversation);

        // Un chat ya tomado por otra persona solo lo reasigna un administrador.
        $takenByOther = $conversation->assigned_user_id !== null && (int) $conversation->assigned_user_id !== (int) auth()->id();
        abort_if($takenByOther && ! $this->access->isBusinessAdmin(auth()->user(), (int) $connection->business_id), 403, __('whatsapp::lang.taken_by_other'));

        DB::transaction(function () use ($conversation) {
            $locked = WhatsAppConversation::whereKey($conversation->id)->lockForUpdate()->first();
            $locked->forceFill([
                'mode' => WhatsAppConversation::MODE_MANUAL,
                'assigned_user_id' => auth()->id(),
                'taken_at' => now(),
                'needs_attention' => false,
            ])->save();

            // Mensajes aún en cola: el bot ya no los contestará.
            WhatsAppMessage::where('conversation_id', $conversation->id)
                ->where('direction', WhatsAppMessage::IN)
                ->where('status', 'queued')
                ->update(['status' => 'skipped_manual', 'updated_at' => now()]);
        });

        activity('whatsapp')->causedBy(auth()->user())
            ->withProperties(['business_id' => $connection->business_id, 'conversation_id' => $conversation->id])
            ->log('conversation_taken');

        return redirect()->route('whatsapp.inbox.show', $conversation->id)
            ->with('status', ['success' => 1, 'msg' => __('whatsapp::lang.taken')]);
    }

    /** Reactiva el bot. No reprocesa mensajes anteriores. */
    public function release(int $conversation)
    {
        $connection = $this->connection();
        $conversation = $this->conversation($connection, $conversation);

        $mayRelease = (int) $conversation->assigned_user_id === (int) auth()->id()
            || $conversation->assigned_user_id === null
            || $this->access->isBusinessAdmin(auth()->user(), (int) $connection->business_id);
        abort_unless($mayRelease, 403);

        $conversation->forceFill([
            'mode' => WhatsAppConversation::MODE_BOT,
            'assigned_user_id' => null,
            'taken_at' => null,
            'needs_attention' => false,
            'bot_context' => ['options' => [], 'misses' => 0],
        ])->save();

        activity('whatsapp')->causedBy(auth()->user())
            ->withProperties(['business_id' => $connection->business_id, 'conversation_id' => $conversation->id])
            ->log('bot_reactivated');

        return redirect()->route('whatsapp.inbox.show', $conversation->id)
            ->with('status', ['success' => 1, 'msg' => __('whatsapp::lang.released')]);
    }

    public function reply(Request $request, int $conversation, GraphApiClient $graph)
    {
        $connection = $this->connection();
        $conversation = $this->conversation($connection, $conversation);
        $data = $request->validate(['body' => 'required|string|max:4000']);

        abort_unless($conversation->isManual() && (int) $conversation->assigned_user_id === (int) auth()->id(), 403, __('whatsapp::lang.take_first'));

        if (! $conversation->withinServiceWindow()) {
            return back()->withErrors(['body' => __('whatsapp::lang.window_closed')])->withInput();
        }
        if (! $connection->isReadyForTraffic()) {
            return back()->withErrors(['body' => __('whatsapp::lang.not_ready')])->withInput();
        }

        $message = WhatsAppMessage::create([
            'business_id' => $connection->business_id,
            'connection_id' => $connection->id,
            'conversation_id' => $conversation->id,
            'direction' => WhatsAppMessage::OUT,
            'sender' => 'agent',
            'user_id' => auth()->id(),
            'type' => 'text',
            'body' => $data['body'],
            'status' => 'pending',
        ]);

        $result = $graph->sendText($connection, $conversation->wa_id, $data['body']);
        $message->forceFill($result['ok']
            ? ['status' => 'sent', 'provider_message_id' => $result['id']]
            : ['status' => 'failed', 'error_code' => $result['error_code'], 'error_message' => $result['error_message']]
        )->save();
        $conversation->forceFill(['last_message_at' => now()])->save();

        return redirect()->route('whatsapp.inbox.show', $conversation->id)->with('status', $result['ok']
            ? ['success' => 1, 'msg' => __('whatsapp::lang.sent')]
            : ['success' => 0, 'msg' => __('whatsapp::lang.send_failed')]);
    }
}
