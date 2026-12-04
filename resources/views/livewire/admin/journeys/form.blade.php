<div>
    <form wire:submit="save" class="space-y-8 max-w-4xl">
        <div class="grid gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Name</label>
                <input type="text" wire:model.live="name" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Slug</label>
                <input type="text" wire:model="slug" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Days</label>
                <input type="number" wire:model="days" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Subtitle</label>
                <input type="text" wire:model="subtitle" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Teaser</label>
                <textarea rows="2" wire:model="teaser" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Overview</label>
                <textarea rows="5" wire:model="overview" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Price mode</label>
                <select wire:model="price_mode" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <option value="from">From $X</option>
                    <option value="tailored">Tailored to your journey</option>
                    <option value="proposal">Request a private proposal</option>
                </select>
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">From price</label>
                <input type="text" wire:model="price_from" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Best time</label>
                <input type="text" wire:model="best_time" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Pace</label>
                <select wire:model="pace" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    @foreach(['Unhurried', 'Balanced', 'Active'] as $paceOption)
                        <option value="{{ $paceOption }}">{{ $paceOption }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Vehicle</label>
                <input type="text" wire:model="vehicle" placeholder="Private vehicle" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Best season tags (comma separated)</label>
                <input type="text" wire:model="seasonTagsLine" placeholder="Jun–Sep, Dec–Feb" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div>
                <p class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Tiers offered</p>
                <div class="flex gap-5 pt-2">
                    <label class="text-sm"><input type="checkbox" value="essential" wire:model="tiers" class="rounded text-forest"> Essential</label>
                    <label class="text-sm"><input type="checkbox" value="premium" wire:model="tiers" class="rounded text-forest"> Premium</label>
                </div>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Practical (HTML ok)</label>
                <textarea rows="4" wire:model="practical" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Map embed URL</label>
                <input type="url" wire:model="map_embed_url" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Included (one per line)</label>
                <textarea rows="4" wire:model="includedLines" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Not included (one per line)</label>
                <textarea rows="4" wire:model="notIncludedLines" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Status</label>
                <select wire:model="status" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
            </div>
            <div>
                <label class="block text-xs tracking-[0.14em] uppercase text-muted mb-2">Cover</label>
                <input type="file" wire:model="cover" accept="image/*">
            </div>
        </div>

        <div>
            @include('livewire.admin.partials.video-field', ['record' => $journey ?? null, 'uploader' => $videoUploader])
        </div>

        <section class="space-y-4 border-t border-sand-deep/30 pt-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl text-forest">Route stops</h2>
                    <p class="mt-1 text-sm text-muted">Ordered places on the route. Latitude and longitude place them on the route map.</p>
                </div>
                <button type="button" wire:click="addStop" class="text-sm text-forest hover:underline">Add stop</button>
            </div>
            @foreach($routeStops as $stopIndex => $stop)
                <div class="grid gap-3 border border-sand-deep/30 p-4 md:grid-cols-[2rem_2fr_1fr_1fr_1fr_auto] md:items-center" wire:key="route-stop-{{ $stopIndex }}">
                    <span class="font-display text-xl text-forest">{{ $stopIndex + 1 }}</span>
                    <input type="text" wire:model="routeStops.{{ $stopIndex }}.name" placeholder="Place name" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <input type="number" min="0" wire:model="routeStops.{{ $stopIndex }}.nights" placeholder="Nights" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <input type="text" wire:model="routeStops.{{ $stopIndex }}.lat" placeholder="Latitude" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <input type="text" wire:model="routeStops.{{ $stopIndex }}.lng" placeholder="Longitude" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <div class="flex gap-3 text-sm">
                        <button type="button" wire:click="moveStopUp({{ $stopIndex }})" class="text-muted hover:text-charcoal" @disabled($stopIndex === 0)>Up</button>
                        <button type="button" wire:click="moveStopDown({{ $stopIndex }})" class="text-muted hover:text-charcoal" @disabled($stopIndex === count($routeStops) - 1)>Down</button>
                        <button type="button" wire:click="removeStop({{ $stopIndex }})" class="text-red-600 hover:underline">Remove</button>
                    </div>
                    @error('routeStops.'.$stopIndex.'.lat') <p class="text-sm text-red-600 md:col-span-6">{{ $message }}</p> @enderror
                    @error('routeStops.'.$stopIndex.'.lng') <p class="text-sm text-red-600 md:col-span-6">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </section>

        <section class="space-y-4 border-t border-sand-deep/30 pt-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl text-forest">Day by day</h2>
                    <p class="mt-1 text-sm text-muted">Title, description, lodging, meals, optional day image, and optional day video.</p>
                </div>
                <button type="button" wire:click="addDay" class="text-sm text-forest hover:underline">Add day</button>
            </div>

            @foreach($itineraryDays as $index => $day)
                <div class="space-y-3 border border-sand-deep/30 p-4" wire:key="itinerary-day-{{ $index }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs tracking-[0.14em] uppercase text-muted">Day {{ $day['day'] ?? $index + 1 }}</p>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <button type="button" wire:click="moveDayUp({{ $index }})" class="text-muted hover:text-charcoal" @disabled($index === 0)>Up</button>
                            <button type="button" wire:click="moveDayDown({{ $index }})" class="text-muted hover:text-charcoal" @disabled($index === count($itineraryDays) - 1)>Down</button>
                            <button type="button" wire:click="removeDay({{ $index }})" class="text-red-700 hover:underline">Remove</button>
                        </div>
                    </div>

                    <input type="text" wire:model="itineraryDays.{{ $index }}.title" placeholder="Day title" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                    <textarea rows="3" wire:model="itineraryDays.{{ $index }}.description" placeholder="What happens this day" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"></textarea>

                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <label class="block text-xs tracking-[0.12em] uppercase text-muted mb-2">Lodging (linked stay)</label>
                            <select wire:model="itineraryDays.{{ $index }}.stay_id" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                                <option value="">None / use label below</option>
                                @foreach($stays as $stay)
                                    <option value="{{ $stay->id }}">{{ $stay->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs tracking-[0.12em] uppercase text-muted mb-2">Lodging label (fallback)</label>
                            <input type="text" wire:model="itineraryDays.{{ $index }}.stay_name" placeholder="e.g. Entebbe hotel" class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest">
                        </div>
                    </div>

                    <div>
                        <p class="text-xs tracking-[0.12em] uppercase text-muted mb-2">Meals</p>
                        <div class="flex flex-wrap gap-4 text-sm">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" value="B" wire:model="itineraryDays.{{ $index }}.meals" class="rounded text-forest"> Breakfast
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" value="L" wire:model="itineraryDays.{{ $index }}.meals" class="rounded text-forest"> Lunch
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" value="D" wire:model="itineraryDays.{{ $index }}.meals" class="rounded text-forest"> Dinner
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs tracking-[0.12em] uppercase text-muted mb-2">Day images (optional)</label>
                        @if(!empty($day['image_paths']))
                            <div class="mb-3 flex flex-wrap gap-3">
                                @foreach($day['image_paths'] as $pathIndex => $path)
                                    <div class="relative">
                                        <img src="{{ $uploader->url($path) }}" alt="" class="h-20 w-28 object-cover">
                                        <button
                                            type="button"
                                            wire:click="removeDayImagePath({{ $index }}, {{ $pathIndex }})"
                                            class="mt-1 block text-xs text-red-700 hover:underline"
                                        >Remove</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <input type="file" wire:model="dayImageUploads.{{ $index }}" accept="image/*" multiple class="text-sm w-full">
                        <p class="mt-1 text-xs text-muted">You can select multiple images for this day.</p>
                        <div wire:loading wire:target="dayImageUploads.{{ $index }}" class="text-xs text-muted mt-1">Uploading…</div>
                        @error('dayImageUploads.'.$index) <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        @error('dayImageUploads.'.$index.'.*') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs tracking-[0.12em] uppercase text-muted mb-2">Day video URL (optional)</label>
                        <input
                            type="url"
                            wire:model="itineraryDays.{{ $index }}.video_url"
                            placeholder="YouTube or MP4 URL"
                            class="w-full border-sand-deep/40 focus:border-forest focus:ring-forest"
                        >
                        <p class="mt-1 text-xs text-muted">Shown with the day images on the itinerary page.</p>
                        @error('itineraryDays.'.$index.'.video_url') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endforeach
        </section>

        <div class="grid gap-6 md:grid-cols-2">
            <div>
                <p class="text-xs tracking-[0.14em] uppercase text-muted mb-2">Countries</p>
                @foreach($countries as $country)
                    <label class="flex items-center gap-2 text-sm mb-1"><input type="checkbox" value="{{ $country->id }}" wire:model="countryIds" class="rounded text-forest"> {{ $country->name }}</label>
                @endforeach
            </div>
            <div>
                <p class="text-xs tracking-[0.14em] uppercase text-muted mb-2">Experiences</p>
                @foreach($experiences as $experience)
                    <label class="flex items-center gap-2 text-sm mb-1"><input type="checkbox" value="{{ $experience->id }}" wire:model="experienceIds" class="rounded text-forest"> {{ $experience->name }}</label>
                @endforeach
            </div>
            <div>
                <p class="text-xs tracking-[0.14em] uppercase text-muted mb-2">Destinations</p>
                @foreach($destinations as $destination)
                    <label class="flex items-center gap-2 text-sm mb-1"><input type="checkbox" value="{{ $destination->id }}" wire:model="destinationIds" class="rounded text-forest"> {{ $destination->name }}</label>
                @endforeach
            </div>
            <div>
                <p class="text-xs tracking-[0.14em] uppercase text-muted mb-2">Selected stays</p>
                @foreach($stays as $stay)
                    <div class="flex flex-wrap items-center gap-2 mb-2" wire:key="stay-row-{{ $stay->id }}">
                        <label class="flex items-center gap-2 text-sm min-w-[10rem]"><input type="checkbox" value="{{ $stay->id }}" wire:model.live="stayIds" class="rounded text-forest"> {{ $stay->name }}</label>
                        @if(in_array((string) $stay->id, array_map('strval', $stayIds), true))
                            <select wire:model="stayMeta.{{ $stay->id }}.tier" class="py-1 text-sm border-sand-deep/40 focus:border-forest focus:ring-forest">
                                <option value="both">Both tiers</option>
                                <option value="essential">Essential</option>
                                <option value="premium">Premium</option>
                            </select>
                            <input type="number" min="0" wire:model="stayMeta.{{ $stay->id }}.nights" placeholder="Nights" class="w-24 py-1 text-sm border-sand-deep/40 focus:border-forest focus:ring-forest">
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <div class="flex gap-4">
            <label class="text-sm"><input type="checkbox" wire:model="is_signature" class="rounded text-forest"> Signature</label>
            <label class="text-sm"><input type="checkbox" wire:model="is_multi_country" class="rounded text-forest"> Multi-country</label>
            <label class="text-sm"><input type="checkbox" wire:model="is_featured" class="rounded text-forest"> Featured</label>
        </div>
        <button type="submit" class="btn-primary text-xs">Save journey</button>
    </form>
</div>
