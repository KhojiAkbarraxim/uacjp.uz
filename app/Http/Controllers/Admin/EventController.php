<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesImageUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventRequest;
use App\Models\Event;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EventController extends Controller
{
    use HandlesImageUploads;

    public function index(Request $request)
    {
        $events = Event::query()
            ->when($request->input('when') === 'upcoming', fn ($q) => $q->whereDate('date', '>=', today()))
            ->when($request->input('when') === 'past', fn ($q) => $q->whereDate('date', '<', today()))
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('admin.events.create', [
            'event' => new Event(['date' => today()]),
            'regions' => Region::orderBy('sort_order')->get(),
        ]);
    }

    public function store(EventRequest $request)
    {
        $event = Event::create($this->payload($request));
        $event->regions()->sync($request->input('regions', []));
        $this->syncGalleryImages($request, $event, 'events');

        return redirect()->route('admin.events.index')
            ->with('success', 'Event created.');
    }

    public function edit(Event $event)
    {
        return view('admin.events.edit', [
            'event' => $event->load('regions'),
            'regions' => Region::orderBy('sort_order')->get(),
        ]);
    }

    public function update(EventRequest $request, Event $event)
    {
        $event->update($this->payload($request, $event));
        $event->regions()->sync($request->input('regions', []));
        $this->syncGalleryImages($request, $event, 'events');

        return redirect()->route('admin.events.index')
            ->with('success', 'Event updated.');
    }

    public function destroy(Event $event)
    {
        $this->deleteUploadedImage($event->thumbnail);
        $this->deleteGalleryImages($event);
        $event->delete();

        return redirect()->route('admin.events.index')
            ->with('success', 'Event deleted.');
    }

    private function payload(EventRequest $request, ?Event $event = null): array
    {
        $data = $request->validated();

        unset($data['regions'], $data['thumbnail_file'], $data['gallery_images'], $data['delete_images']);
        $data['thumbnail'] = $this->storeImage($request, 'thumbnail_file', 'events', $event?->thumbnail);
        $data['is_past'] = Carbon::parse($data['date'])->startOfDay()->lt(today());

        return $data;
    }
}
