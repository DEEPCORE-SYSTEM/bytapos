<?php

namespace Modules\Ecommerce\Services;

use App\Models\Contact;
use Illuminate\Support\Str;
use Modules\Ecommerce\Entities\EcommerceAiConversation;
use Modules\Ecommerce\Entities\EcommerceCustomerActivity;
use Modules\Ecommerce\Entities\EcommerceCustomerPreference;

class CustomerAiMemoryService
{
    public function preference(int $businessId, int $contactId): EcommerceCustomerPreference
    {
        return EcommerceCustomerPreference::firstOrCreate(
            ['business_id' => $businessId, 'contact_id' => $contactId],
            ['personalized_recommendations' => true, 'operational_emails' => true, 'marketing_emails' => false]
        );
    }

    public function activeConversation(int $businessId, int $contactId, ?int $locationId = null): EcommerceAiConversation
    {
        $conversation = EcommerceAiConversation::where('business_id', $businessId)
            ->where('contact_id', $contactId)
            ->latest('last_message_at')
            ->latest('id')
            ->first();

        if ($conversation && optional($conversation->last_message_at)->greaterThan(now()->subDays(30))) {
            return $conversation;
        }

        return EcommerceAiConversation::create([
            'business_id' => $businessId,
            'contact_id' => $contactId,
            'location_id' => $locationId,
            'title' => 'Asistencia de compra',
            'last_message_at' => now(),
        ]);
    }

    public function conversationContext(int $businessId, int $contactId, ?int $locationId = null, int $limit = 10): array
    {
        $conversation = $this->activeConversation($businessId, $contactId, $locationId);

        return $conversation->messages()->latest('id')->limit($limit)->get()->reverse()->values()
            ->map(fn ($message) => ['role' => $message->role, 'content' => $message->content])
            ->all();
    }

    public function append(int $businessId, int $contactId, ?int $locationId, string $role, string $content, array $metadata = []): EcommerceAiConversation
    {
        $conversation = $this->activeConversation($businessId, $contactId, $locationId);
        $conversation->messages()->create([
            'role' => $role,
            'content' => trim($content),
            'metadata' => $metadata ?: null,
        ]);
        if ($role === 'user' && ($conversation->messages()->count() <= 2 || $conversation->title === 'Asistencia de compra')) {
            $conversation->title = Str::limit(trim($content), 70);
        }
        $conversation->last_message_at = now();
        $conversation->save();

        return $conversation;
    }

    public function history(int $businessId, int $contactId, int $limit = 30): array
    {
        $conversation = EcommerceAiConversation::where('business_id', $businessId)
            ->where('contact_id', $contactId)->latest('last_message_at')->first();

        if (! $conversation) {
            return ['conversation_id' => null, 'messages' => []];
        }

        return [
            'conversation_id' => $conversation->id,
            'messages' => $conversation->messages()->latest('id')->limit($limit)->get()->reverse()->values()
                ->map(fn ($message) => ['role' => $message->role, 'content' => $message->content])->all(),
        ];
    }

    public function startNew(int $businessId, int $contactId, ?int $locationId = null): EcommerceAiConversation
    {
        return EcommerceAiConversation::create([
            'business_id' => $businessId, 'contact_id' => $contactId, 'location_id' => $locationId,
            'title' => 'Nueva conversación', 'last_message_at' => now(),
        ]);
    }

    public function deleteHistory(int $businessId, int $contactId): void
    {
        EcommerceAiConversation::where('business_id', $businessId)->where('contact_id', $contactId)->delete();
        EcommerceCustomerActivity::where('business_id', $businessId)->where('contact_id', $contactId)->delete();
    }

    public function recordActivity(Contact $contact, int $businessId, ?int $locationId, string $type, array $data = []): void
    {
        if (! $this->preference($businessId, (int) $contact->id)->personalized_recommendations) {
            return;
        }

        EcommerceCustomerActivity::create([
            'business_id' => $businessId,
            'contact_id' => $contact->id,
            'location_id' => $locationId,
            'product_id' => $data['product_id'] ?? null,
            'variation_id' => $data['variation_id'] ?? null,
            'type' => $type,
            'metadata' => array_diff_key($data, array_flip(['product_id', 'variation_id'])) ?: null,
            'occurred_at' => now(),
        ]);
    }

    public function recommendations(int $businessId, int $contactId): array
    {
        if (! $this->preference($businessId, $contactId)->personalized_recommendations) {
            return [];
        }

        return EcommerceCustomerActivity::where('business_id', $businessId)->where('contact_id', $contactId)
            ->whereNotNull('product_id')->where('occurred_at', '>=', now()->subDays(60))
            ->selectRaw('product_id, COUNT(*) as interest')->groupBy('product_id')->orderByDesc('interest')
            ->limit(5)->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }
}
