<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

/**
 * Anonymous home page only: a first-time visitor (no account / referral cookie, no query string) gets the same page as everybody else,
 * so the response carries no Set-Cookie (session / XSRF) and is marked shareable for 60 seconds at the Cloudflare edge.
 * Anyone with an account (dfa), referral (dfref) or an existing session cookie is untouched. The session starts as before on their first cart / form action.
 */
class AnonHomeCacheable {
  public function handle(Request $r, Closure $next) {
    $res = $next($r);
    try {
      if ($r->isMethod('GET') && $r->getPathInfo() === '/' && !$r->query() && $res->getStatusCode() === 200 && !$r->ajax()
        && !$r->cookies->has('dfa') && !$r->cookies->has('dfref') && !$r->cookies->has('channelpreview') && !$r->cookies->has('chpv') && !\App\Support\ChannelScope::cur() && !$r->cookies->has((string) config('session.cookie')) && !$r->cookies->has('XSRF-TOKEN')
        && !preg_match('/^\/?(admin|marine|supplier)/i', ltrim($r->getPathInfo(), '/')) && isset($res->headers)) {
        foreach ($res->headers->getCookies() as $c) $res->headers->removeCookie($c->getName(), $c->getPath(), $c->getDomain());
        $res->headers->set('Cache-Control', 'public, max-age=0, s-maxage=60');
        $res->headers->set('X-Edge-Cacheable', '1');
      }
    } catch (\Throwable $e) { /* never block a request because of this */ }
    return $res;
  }
}
