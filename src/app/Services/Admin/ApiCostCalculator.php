<?php

namespace App\Services\Admin;

class ApiCostCalculator
{
    public const CLAUDE_TOKEN_USD = 0.000003;
    public const ELEVENLABS_CHARACTER_USD = 0.00003;
    public const OPENAI_EMBEDDING_TOKEN_USD = 0.0000001;

    public function claude(?int $inputTokens, ?int $outputTokens): float
    {
        return (($inputTokens ?? 0) + ($outputTokens ?? 0)) * self::CLAUDE_TOKEN_USD;
    }

    public function elevenLabs(?int $characters): float
    {
        return ($characters ?? 0) * self::ELEVENLABS_CHARACTER_USD;
    }

    public function openAiEmbeddings(?int $tokens): float
    {
        return ($tokens ?? 0) * self::OPENAI_EMBEDDING_TOKEN_USD;
    }
}
