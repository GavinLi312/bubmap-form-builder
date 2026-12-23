<?php

namespace Bubmap\FormBuilder\Http\Controllers;

use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Services\SubmissionService;
use Bubmap\FormBuilder\Support\FormEmbed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public face of a form: the page a visitor fills in and the endpoint that
 * accepts the answer.
 *
 * A form outside its publish window is a 404, the same as one still in draft:
 * the URL does not exist until the form is open. The page component, path and
 * login route are config, so the host can add its own chrome by extending this
 * controller rather than the package knowing about the host's layout.
 */
class PublicFormController extends Controller
{
    public function __construct(protected SubmissionService $submissionService) {}

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        abort_unless((bool) config('form-builder.public.page_enabled', true), 404);

        $form = $this->submissionService->accepting($slug);

        if (($redirect = $this->loginGate($request, $form)) !== null) {
            return $redirect;
        }

        return Inertia::render((string) config('form-builder.public.page'), [
            ...FormEmbed::payload($form),
            ...$this->pageProps($form),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $form = $this->submissionService->accepting($slug);

        if (($redirect = $this->loginGate($request, $form)) !== null) {
            return $redirect;
        }

        $this->submissionService->submit($form, $request);

        return redirect()
            ->to($this->returnUrl($request, $form))
            // A form embedded in a host page shares the flash bag with the
            // page's own flows, so its confirmation carries a key of its own.
            ->with('form_success', $form->settings->success_message ?: __('form-builder::form-builder.messages.submitted'));
    }

    /**
     * Extra props a host adds to the public page, such as its navigation
     * options and its SEO head. The package's page needs none of them, so the
     * default is empty.
     *
     * @return array<string, mixed>
     */
    protected function pageProps(Form $form): array
    {
        return [];
    }

    /**
     * A form that asks for an account turns a guest away before the page is
     * drawn. Without a configured login route there is nowhere to send them,
     * so the request is refused plainly rather than redirecting in a loop.
     */
    private function loginGate(Request $request, Form $form): ?RedirectResponse
    {
        if (! $form->settings->require_login || $request->user() !== null) {
            return null;
        }

        $loginRoute = (string) config('form-builder.public.login_route');

        abort_unless(Route::has($loginRoute), 403);

        return redirect()->guest(route($loginRoute));
    }

    /**
     * Where a visitor lands after submitting.
     *
     * A form embedded in one of the host's pages confirms in place, so the
     * visitor is sent back to the page they answered on: the browser's Referer
     * names it, and a full page load in the same session leaves its URL in the
     * session. Only a same-origin address is followed, so a forged Referer
     * cannot turn the form into an open redirect. While the standalone page is
     * off its URL is never a target either: a visit to it was a 404, so
     * sending the visitor there would only miss a second time. Without a
     * usable page, the form's own page is the fallback where the host serves
     * it, and the site root where it does not.
     */
    private function returnUrl(Request $request, Form $form): string
    {
        $pageEnabled = (bool) config('form-builder.public.page_enabled', true);
        $previous = $request->headers->get('referer');

        if (! is_string($previous) || $previous === '') {
            $previous = $request->session()->previousUrl();
        }

        if (is_string($previous) && $previous !== ''
            && $this->isSameOrigin($previous, $request)
            && ($pageEnabled || ! $this->isStandalonePageUrl($previous, $form))) {
            return $previous;
        }

        return $pageEnabled
            ? route((string) config('form-builder.public.name_prefix').'show', $form->slug)
            : url('/');
    }

    private function isSameOrigin(string $url, Request $request): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        $origin = $parts['scheme'].'://'.$parts['host'];

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return strcasecmp($origin, $request->getSchemeAndHttpHost()) === 0;
    }

    private function isStandalonePageUrl(string $url, Form $form): bool
    {
        $path = trim((string) config('form-builder.public.path', 'forms'), '/');

        return trim((string) parse_url($url, PHP_URL_PATH), '/') === $path.'/'.$form->slug;
    }
}
