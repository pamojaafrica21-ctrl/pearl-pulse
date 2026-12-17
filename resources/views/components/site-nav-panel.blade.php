@props([
    'primary' => [],
    'about' => [],
    'forYou' => [],
    'practical' => [],
    'contact' => [],
])

<div
    class="site-nav-panel site-nav-panel--simple"
    x-show="navOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 -translate-x-4"
    x-transition:enter-end="opacity-100 translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-x-0"
    x-transition:leave-end="opacity-0 -translate-x-4"
    role="dialog"
    aria-label="Site navigation"
    :aria-hidden="(!navOpen).toString()"
>
    <div class="site-nav-panel__inner site-nav-panel__inner--simple">
        <button type="button" class="site-nav-panel__close" @click="closeNav()" aria-label="Close menu">
            <span aria-hidden="true">×</span>
            <span class="sr-only">Close</span>
        </button>

        <div class="site-nav-panel__simple">
            <nav class="site-nav-panel__primary" aria-label="Primary">
                @foreach($primary as $item)
                    <a href="{{ $item['href'] }}" class="site-nav-panel__primary-link" @click="closeNav()">
                        <x-nav-icon :name="$item['icon'] ?? 'circle'" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <button
                    type="button"
                    class="site-nav-panel__primary-link site-nav-panel__primary-link--toggle"
                    :class="navSection === 'about' && 'is-active'"
                    @click="setSection('about')"
                    :aria-expanded="(navSection === 'about').toString()"
                >
                    <x-nav-icon name="book" />
                    <span>About</span>
                    <span class="site-nav-panel__chevron" aria-hidden="true">›</span>
                </button>
                <div class="site-nav-panel__drop" x-show="navSection === 'about'" x-cloak>
                    @foreach($about as $item)
                        <a href="{{ $item['href'] }}" class="site-nav-panel__drop-link" @click="closeNav()">
                            <x-nav-icon :name="$item['icon'] ?? 'circle'" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>

            <div class="site-nav-panel__group">
                <p class="site-nav-panel__eyebrow">For You</p>
                @foreach($forYou as $item)
                    <a href="{{ $item['href'] }}" class="site-nav-panel__drop-link" @click="closeNav()">
                        <x-nav-icon :name="$item['icon'] ?? 'circle'" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="site-nav-panel__group">
                <button
                    type="button"
                    class="site-nav-panel__group-toggle"
                    :class="navSection === 'practical' && 'is-active'"
                    @click="setSection('practical')"
                    :aria-expanded="(navSection === 'practical').toString()"
                >
                    <span>Practical Information</span>
                    <span class="site-nav-panel__chevron" aria-hidden="true">›</span>
                </button>
                <div class="site-nav-panel__drop" x-show="navSection === 'practical'" x-cloak>
                    @foreach($practical as $item)
                        <a href="{{ $item['href'] }}" class="site-nav-panel__drop-link" @click="closeNav()">
                            <x-nav-icon :name="$item['icon'] ?? 'circle'" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="site-nav-panel__group">
                <button
                    type="button"
                    class="site-nav-panel__group-toggle"
                    :class="navSection === 'contact' && 'is-active'"
                    @click="setSection('contact')"
                    :aria-expanded="(navSection === 'contact').toString()"
                >
                    <span>Contact</span>
                    <span class="site-nav-panel__chevron" aria-hidden="true">›</span>
                </button>
                <div class="site-nav-panel__drop" x-show="navSection === 'contact'" x-cloak>
                    @foreach($contact as $item)
                        <a href="{{ $item['href'] }}" class="site-nav-panel__drop-link" @click="closeNav()">
                            <x-nav-icon :name="$item['icon'] ?? 'circle'" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
