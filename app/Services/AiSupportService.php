<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiSupportService
{
    protected $apiKey;
    protected $endpoint = 'https://api.openai.com/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = config('services.openai.key', 'mock_key');
    }

    /**
     * Generate an AI summary for a long ticket thread
     */
    public function summarizeTicket(Ticket $ticket): void
    {
        // For local dev/testing without an API key, return a mock response.
        if ($this->apiKey === 'mock_key' || empty($this->apiKey)) {
            $summary = "Mock AI Summary: The client is experiencing an issue regarding '{$ticket->subject}'. Awaiting admin review.";
            $ticket->update(['ai_summary' => $summary]);
            return;
        }

        $thread = $this->buildThreadContext($ticket);

        $prompt = "You are a senior web hosting support manager. Please provide a concise, 2-3 sentence summary of the following support ticket thread to quickly catch up an administrator on the core issue:\n\n" . $thread;

        $summary = $this->callAi($prompt);
        $ticket->update(['ai_summary' => $summary]);
    }

    /**
     * Auto-suggest a reply for staff based on context
     */
    public function draftReply(Ticket $ticket): string
    {
        if ($this->apiKey === 'mock_key' || empty($this->apiKey)) {
            return "Hello {$ticket->user->name},\n\nThank you for reaching out regarding '{$ticket->subject}'. We are currently looking into this issue and will update you shortly.\n\nBest regards,\nSupport Team";
        }

        $thread = $this->buildThreadContext($ticket);

        $prompt = "You are an expert technical support agent for a premium web hosting company. Based on the following ticket thread, write a highly professional, polite, and technically accurate reply to the client. Do not use placeholders like [Your Name].\n\n" . $thread;

        return $this->callAi($prompt);
    }

    protected function buildThreadContext(Ticket $ticket): string
    {
        $context = "";

        $ticket->loadMissing('replies.user.roles');
        
        foreach ($ticket->replies as $reply) {
            $role = $this->replyRoleLabel($reply->user, (bool) $reply->is_ai_generated);
            $name = $reply->user?->name ?? $role;
            $context .= "{$role} ({$name}): {$reply->message}\n\n";
        }

        return $context;
    }

    protected function replyRoleLabel(?User $user, bool $isAiGenerated = false): string
    {
        if ($user === null) {
            return $isAiGenerated ? 'AI Assistant' : 'System';
        }

        return $user->hasAnyRole(['super-admin', 'admin', 'support-staff'])
            ? 'Support Agent'
            : 'Client';
    }

    protected function callAi($prompt)
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(10)
                ->post($this->endpoint, [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a helpful, professional web hosting support AI.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'max_tokens' => 300,
                    'temperature' => 0.7
                ]);

            if ($response->successful()) {
                return $response->json('choices.0.message.content');
            }

            Log::error('OpenAI API Error: ' . $response->body());
            return "AI feature temporarily unavailable due to API error.";
        } catch (\Exception $e) {
            Log::error('OpenAI API Exception: ' . $e->getMessage());
            return "AI feature temporarily unavailable.";
        }
    }
}
