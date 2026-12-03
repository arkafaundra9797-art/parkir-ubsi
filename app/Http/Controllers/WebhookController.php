<?php
namespace App\Http\Controllers;

use App\Services\WebhookProcessor;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, WebhookProcessor $processor)
    {
        abort_unless($gateway === config('payment.driver'), 404);

        [$status, $message] = $processor->process($request->getContent(), (string) $request->header('X-Signature'));

        return response()->json(['message' => $message], $status);
    }
}