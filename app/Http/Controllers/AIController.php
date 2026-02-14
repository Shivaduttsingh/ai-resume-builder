<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIController extends Controller
{
    /**
     * System prompts tailored to each resume context.
     */
    private const SYSTEM_PROMPTS = [
        'experience' => 'You are an expert ATS resume writer. Rewrite the following bullet point to be impactful, use action verbs, and highlight metrics. Return ONLY the rewritten text.',

        'summary' => 'You are an expert ATS resume writer. Rewrite the following professional summary to be compelling, concise, and keyword-rich for ATS systems. Highlight key strengths and accomplishments. Return ONLY the rewritten text.',

        'education' => 'You are an expert ATS resume writer. Rewrite the following education description to highlight academic achievements, relevant coursework, and honors. Return ONLY the rewritten text.',

        'skill' => 'You are an expert ATS resume writer. Suggest a more professional or industry-standard name for the following skill. Return ONLY the improved skill name.',
    ];

    /**
     * Enhance resume text using an LLM.
     *
     * POST /api/ai/enhance-text
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function enhanceText(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text_input' => 'required|string|max:5000',
            'context'    => 'required|string|in:experience,summary,education,skill',
        ]);

        $apiKey = config('services.openai.api_key');

        if (empty($apiKey)) {
            return response()->json([
                'error' => 'OpenAI API key is not configured. Set OPENAI_API_KEY in your .env file.',
            ], 500);
        }

        $systemPrompt = self::SYSTEM_PROMPTS[$validated['context']];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])
                ->timeout(30)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'       => config('services.openai.model', 'gpt-4o-mini'),
                    'messages'    => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $validated['text_input']],
                    ],
                    'temperature' => 0.7,
                    'max_tokens'  => 500,
                ]);

            if ($response->failed()) {
                Log::error('OpenAI API error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to enhance text. Please try again.',
                ], 502);
            }

            $data = $response->json();
            $enhancedText = $data['choices'][0]['message']['content'] ?? '';

            return response()->json([
                'enhanced_text' => trim($enhancedText),
            ]);
        } catch (\Exception $e) {
            Log::error('AI Enhancement failed', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'AI service is currently unavailable. Please try again later.',
            ], 503);
        }
    }
}
