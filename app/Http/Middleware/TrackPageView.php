<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Tour;
use App\Support\Geo\GeoIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records one page view for every successful public page shown to a real visitor.
 *
 * Privacy: no cookies are set and neither the IP address nor the user agent is stored.
 * A visitor is identified only by sha256(day + IP + user agent + APP_KEY), which changes
 * every day and cannot be reversed. The IP address is also looked up in a local
 * database to keep only an approximate location (country and city).
 */
class TrackPageView
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|archiver|facebookexternalhit|facebot|whatsapp|telegram|preview|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|php|scrapy|httpclient|semrush|ahrefs|mj12|dotbot|petalbot|bytespider|gptbot|claudebot|ccbot|perplexity/i';

    private const SKIP_PATHS = ['admin', 'admin/*', 'up', 'robots.txt', 'sitemap.xml', 'storage/*', 'build/*', 'prenotazione/*'];

    private const SOURCES = [
        'google.' => 'Google', 'bing.' => 'Bing', 'duckduckgo.' => 'DuckDuckGo', 'yahoo.' => 'Yahoo', 'ecosia.' => 'Ecosia',
        'facebook.' => 'Facebook', 'fb.' => 'Facebook', 'instagram.' => 'Instagram', 'whatsapp.' => 'WhatsApp', 'wa.me' => 'WhatsApp',
        'tiktok.' => 'TikTok', 'youtube.' => 'YouTube', 'tripadvisor.' => 'Tripadvisor', 't.co' => 'X / Twitter', 'twitter.' => 'X / Twitter',
        'x.com' => 'X / Twitter', 'linkedin.' => 'LinkedIn', 'pinterest.' => 'Pinterest', 'chatgpt.' => 'ChatGPT', 'openai.' => 'ChatGPT',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $this->record($request);
            }
        } catch (Throwable $e) {
            report($e); // statistics must never break the website
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200 || $request->ajax() || $request->prefetch()) {
            return false;
        }

        if ($request->is(...self::SKIP_PATHS) || $request->user()) {
            return false; // staff browsing the site are not counted
        }

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        $ua = (string) $request->userAgent();

        return $ua !== '' && ! preg_match(self::BOT_PATTERN, $ua);
    }

    protected function record(Request $request): void
    {
        $now = now();
        $ua = (string) $request->userAgent();
        $tour = $request->route('tour');

        $location = null;
        if (PageView::hasLocationColumns()) {
            $location = GeoIp::lookup($request->ip());
            if (! $location) {
                // Behind Cloudflare the visitor's country is sent in a header
                $cf = strtoupper((string) $request->headers->get('CF-IPCountry'));
                $location = preg_match('/^[A-Z]{2}$/', $cf) && ! in_array($cf, ['XX', 'T1'], true)
                    ? ['country' => $cf, 'city' => null, 'latitude' => null, 'longitude' => null] : null;
            }
        }

        $row = [
            'viewed_on' => $now->toDateString(),
            'hour' => $now->hour,
            'visitor_hash' => hash('sha256', $now->toDateString().'|'.$request->ip().'|'.$ua.'|'.config('app.key')),
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'tour_id' => $tour instanceof Tour ? $tour->id : null,
            'source' => $this->source($request),
            'device' => $this->device($ua),
            'lang' => $this->language($request),
        ];

        if ($location) {
            $row += $location;
        }

        PageView::create($row);
    }

    /** Where the visit came from; null when the visitor is moving between pages of this site. */
    protected function source(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer');
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));

        if ($host === '') {
            return 'Direct';
        }

        if ($host === strtolower($request->getHost()) || $host === strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))) {
            return null;
        }

        $host = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $host);
        foreach (self::SOURCES as $needle => $label) {
            if (str_starts_with($host, $needle) || str_contains($host, '.'.$needle) || $host === rtrim($needle, '.')) {
                return $label;
            }
        }

        return mb_substr($host, 0, 80);
    }

    protected function device(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua) ? 'mobile' : 'desktop';
    }

    protected function language(Request $request): ?string
    {
        $lang = strtolower(substr((string) $request->headers->get('accept-language'), 0, 2));

        return preg_match('/^[a-z]{2}$/', $lang) ? $lang : null;
    }
}
