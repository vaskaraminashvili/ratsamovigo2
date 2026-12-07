<?php

namespace App\Http\Controllers;

use App\Enums\InviteEventType;
use App\Enums\Priority;
use App\Models\ShoppingList;
use App\Support\InviteFunnel;
use App\Support\ProLimits;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JoinListController extends Controller
{
    private const PREVIEW_ITEMS = 4;

    /**
     * Invite landing page. Guests get the token remembered so register/login can join them afterwards.
     */
    public function show(Request $request, string $token): View
    {
        $list = ShoppingList::query()->where('invite_token', $token)->firstOrFail();

        $list->loadMissing('owner');

        if (! $request->user()) {
            $request->session()->put('invite_token', $token);

            if (! $request->session()->has('referral_code')) {
                $request->session()->put('referral_code', $list->owner->referral_code);
            }
        }

        $items = $list->items()->whereNull('bought_at');

        $members = $list->members()->get();
        $isMember = $request->user() !== null && $members->contains('id', $request->user()->id);

        if (! $isMember && ! $this->isLinkPreviewBot($request) && ! $request->session()->has("invite_opened.{$list->id}")) {
            $request->session()->put("invite_opened.{$list->id}", true);
            InviteFunnel::record(InviteEventType::Opened, $list);
        }

        return view('join', [
            'preview' => (clone $items)
                ->orderByRaw('priority = ? desc', [Priority::Urgent->value])
                ->orderBy('id')
                ->limit(self::PREVIEW_ITEMS)
                ->get(['name', 'priority']),
            'list' => $list->load('owner'),
            'members' => $members,
            'isMember' => $isMember,
            'remaining' => (clone $items)->count(),
            'urgent' => (clone $items)->where('priority', Priority::Urgent)->count(),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $list = ShoppingList::query()->where('invite_token', $token)->firstOrFail();

        if ($blocker = ProLimits::joinBlocker($request->user(), $list)) {
            return redirect()->route('join.show', $token)->withErrors(['join' => $blocker]);
        }

        $changes = $list->members()->syncWithoutDetaching([$request->user()->id]);

        $redirect = redirect()->route('lists.index')->with('status', "შეუერთდი სიას „{$list->name}“.");

        if ($changes['attached'] !== []) {
            $list->notifyMembers($request->user(), "{$request->user()->name} შეუერთდა სიას");
            InviteFunnel::record(InviteEventType::Joined, $list, $request->user());
            $redirect->with('joined_list', true);
        }

        return $redirect;
    }

    /**
     * Chat apps and search engines fetch an invite link to build a preview. Those are not people, so they are not counted as visits.
     */
    private function isLinkPreviewBot(Request $request): bool
    {
        return Str::contains(Str::lower((string) $request->userAgent()), ['bot', 'crawler', 'spider', 'facebookexternalhit', 'whatsapp/']);
    }
}
