<?php

namespace App\Exceptions;

use App\Mail\ExceptionOccured;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Debug\ExceptionHandler as SymfonyExceptionHandler;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Throwable; // Asegúrate de importar la clase del Mailable

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password', 'password', 'password_confirmation',
        'new_password', 'new_password_confirmation', 'confirm_password',
        'license_key', 'activation_secret',
    ];

    protected $dontReport = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Session\TokenMismatchException::class,
        \Illuminate\Validation\ValidationException::class,
    ];

    public function report(Throwable $Throwable)
    {
        if ($this->shouldReport($Throwable)) {
            if (config('app.env') == 'demo') {
                $this->sendEmail($Throwable); // sends an email in demo server
            }
        }

        parent::report($Throwable);
    }

    public function render($request, Throwable $Throwable)
    {
        return parent::render($request, $Throwable);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        return redirect()->guest(route('login'));
    }

    public function sendEmail(Throwable $e)
    {
        try {
            $e = FlattenException::createFromThrowable($e);

            $renderer = new HtmlErrorRenderer;
            $html = $renderer->render($e)->getAsString();

            $email = config('mail.username');

            if (! empty($email)) {
                Mail::to($email)->send(new ExceptionOccured($html));
            }
        } catch (Exception $ex) {
            dd($ex); // Manejo de errores en caso de fallo al enviar el correo
        }
    }
}
