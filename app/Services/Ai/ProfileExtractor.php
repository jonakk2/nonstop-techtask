<?php

namespace App\Services\Ai;

interface ProfileExtractor
{
    /**
     * Turn a free-text description into a structured ContactProfile.
     *
     * @throws ProfileExtractionException when the provider call fails or
     *                                    returns something we cannot parse.
     */
    public function extract(string $description): ContactProfile;
}
