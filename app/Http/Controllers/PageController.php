<?php

namespace App\Http\Controllers;

use App\Support\Content;
use Carbon\Carbon;

class PageController extends Controller
{
    public function home()
    {
        $regions = collect(Content::regions())->take(4)->values()->all();

        return view('pages.home', [
            'pageTitle' => ui('pages.home.title'),
            'metaDescription' => ui('pages.home.meta'),
            'regions' => $regions,
            'latestNews' => Content::news(),
            'events' => Content::upcomingEvents(4),
            'heroStats' => config('uac.hero_stats'),
            'mission' => config('uac.mission'),
            'vision' => config('uac.vision'),
            // The home page shows the partner and the sponsors in one block.
            'partners' => array_merge(config('uac.partners.partners'), config('uac.partners.sponsors')),
        ]);
    }

    public function activities()
    {
        return view('pages.activities', [
            'pageTitle' => ui('pages.activities.title'),
            'metaDescription' => ui('pages.activities.meta'),
        ]);
    }

    public function about()
    {
        return view('pages.about', [
            'pageTitle' => ui('pages.about.title'),
            'metaDescription' => ui('pages.about.meta'),
            'about' => config('uac.about'),
        ]);
    }

    /**
     * "Tariximiz": every meeting in chronological order, grouped by year.
     * The archive is reversed (oldest first) since news is newest-first.
     */
    public function history()
    {
        $milestones = array_reverse(Content::newsArchive());

        $byYear = collect($milestones)->groupBy(
            fn (array $milestone) => Carbon::parse($milestone['date']['en'])->year
        );

        return view('pages.history', [
            'pageTitle' => ui('pages.history.title'),
            'metaDescription' => ui('pages.history.meta'),
            'milestonesByYear' => $byYear,
            'meetingCount' => count($milestones),
            'yearCount' => $byYear->count(),
        ]);
    }

    public function partners()
    {
        return view('pages.partners', [
            'pageTitle' => ui('pages.partners.title'),
            'metaDescription' => ui('pages.partners.meta'),
            'partners' => config('uac.partners'),
        ]);
    }

    public function contact()
    {
        return view('pages.contact', [
            'pageTitle' => ui('pages.contact.title'),
            'metaDescription' => ui('pages.contact.meta'),
            'contact' => [...config('uac.contact'), 'email' => Content::contactEmail(), 'socials' => Content::socials()],
            'faqs' => config('uac.faqs'),
        ]);
    }

    public function join()
    {
        return view('pages.join', [
            'pageTitle' => ui('pages.join.title'),
            'metaDescription' => ui('pages.join.meta'),
            'join' => config('uac.join'),
        ]);
    }
}
