<?php

namespace App\Models\Scrapers;

interface Scraper
{

    public function scrape(): void;

}