@props([
    'variant' => 'order',
    'pose' => 'flat',
])

@php
    $is3dHero = $pose === '3d-hero';
@endphp

@if ($is3dHero)
    <div class="ac-iphone-3d-scene">
        <div class="ac-iphone-3d-float">
            <div class="ac-iphone-3d-body" data-motion-hero-3d>
                <!-- Solid Layered Natural Titanium 3D Depth Extrusion (gap-free rounded corners) -->
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-1" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-2" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-3" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-4" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-5" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-6" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-7" aria-hidden="true"></div>
                <div class="ac-iphone-3d-depth ac-iphone-3d-depth-8" aria-hidden="true"></div>

                <!-- Exposed 3D Right Titanium Side Rail (Antenna Bands, Side Power Button & mmWave Detail) -->
                <div class="ac-iphone-3d-right-rail" aria-hidden="true">
                    <span class="ac-iphone-rail-antenna ac-iphone-rail-antenna-top"></span>
                    <span class="ac-iphone-rail-power"></span>
                    <span class="ac-iphone-rail-mmwave"></span>
                    <span class="ac-iphone-rail-antenna ac-iphone-rail-antenna-bottom"></span>
                </div>

                <!-- Front Titanium Chassis & Super Retina XDR Display -->
                <div class="ac-iphone-frame ac-iphone-frame--3d">
                    <div class="ac-iphone-bezel">
                        <span class="ac-iphone-speaker" aria-hidden="true"></span>

                        <div class="ac-iphone-screen ac-iphone-screen--3d">
                            <!-- iOS Status Bar + Dynamic Island -->
                            <div class="ac-iphone-statusbar" aria-hidden="true">
                                <span class="ac-iphone-time">09:41</span>

                                <div class="ac-iphone-island">
                                    <span class="ac-iphone-camera"></span>
                                </div>

                                <div class="ac-iphone-status-icons">
                                    <svg width="14" height="10" viewBox="0 0 14 10" fill="currentColor">
                                        <rect x="0.5" y="6.8" width="2.2" height="3.2" rx="0.6"/>
                                        <rect x="3.9" y="4.9" width="2.2" height="5.1" rx="0.6"/>
                                        <rect x="7.3" y="2.8" width="2.2" height="7.2" rx="0.6"/>
                                        <rect x="10.7" y="0.8" width="2.2" height="9.2" rx="0.6"/>
                                    </svg>
                                    <svg width="13" height="10" viewBox="0 0 14 10" fill="none">
                                        <path d="M1.2 3.3C4.4 0.7 9.6 0.7 12.8 3.3" stroke="currentColor" stroke-width="1.45" stroke-linecap="round"/>
                                        <path d="M3.4 5.7C5.4 4.1 8.6 4.1 10.6 5.7" stroke="currentColor" stroke-width="1.45" stroke-linecap="round"/>
                                        <circle cx="7" cy="8.3" r="1.25" fill="currentColor"/>
                                    </svg>
                                    <svg width="20" height="10" viewBox="0 0 22 11" fill="none">
                                        <rect x="0.75" y="0.9" width="18" height="9.2" rx="2.5" stroke="currentColor" stroke-opacity="0.42" stroke-width="1.1"/>
                                        <rect x="2.2" y="2.35" width="14.2" height="6.3" rx="1.4" fill="currentColor"/>
                                        <path d="M20.2 3.8V7.2C20.9 6.9 21.3 6.25 21.3 5.5C21.3 4.75 20.9 4.1 20.2 3.8Z" fill="currentColor" fill-opacity="0.45"/>
                                    </svg>
                                </div>
                            </div>

                            <!-- App Screen Viewport -->
                            <div class="ac-iphone-viewport">
                                {{ $slot }}
                            </div>

                            <!-- iOS Home Indicator -->
                            <div class="ac-iphone-homebar" aria-hidden="true"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Ground Contact Shadow -->
        <div class="ac-iphone-3d-shadow" aria-hidden="true"></div>
    </div>
@else
    <div class="ac-iphone-wrap" data-motion-phone>
        <div class="ac-iphone-frame">
            <!-- Physical Natural Titanium Side Hardware Buttons -->
            <span class="ac-iphone-btn ac-iphone-btn-action" aria-hidden="true"></span>
            <span class="ac-iphone-btn ac-iphone-btn-vol-up" aria-hidden="true"></span>
            <span class="ac-iphone-btn ac-iphone-btn-vol-down" aria-hidden="true"></span>
            <span class="ac-iphone-btn ac-iphone-btn-power" aria-hidden="true"></span>

            <div class="ac-iphone-bezel">
                <span class="ac-iphone-speaker" aria-hidden="true"></span>

                <div class="ac-iphone-screen">
                    <!-- iOS Status Bar + Dynamic Island (59pt safe area proportion) -->
                    <div class="ac-iphone-statusbar" aria-hidden="true">
                        <span class="ac-iphone-time">09:41</span>

                        <div class="ac-iphone-island">
                            <span class="ac-iphone-camera"></span>
                        </div>

                        <div class="ac-iphone-status-icons">
                            <!-- Cellular Signal (4 Bars) -->
                            <svg width="14" height="10" viewBox="0 0 14 10" fill="currentColor">
                                <rect x="0.5" y="6.8" width="2.2" height="3.2" rx="0.6"/>
                                <rect x="3.9" y="4.9" width="2.2" height="5.1" rx="0.6"/>
                                <rect x="7.3" y="2.8" width="2.2" height="7.2" rx="0.6"/>
                                <rect x="10.7" y="0.8" width="2.2" height="9.2" rx="0.6"/>
                            </svg>
                            <!-- Wi-Fi -->
                            <svg width="13" height="10" viewBox="0 0 14 10" fill="none">
                                <path d="M1.2 3.3C4.4 0.7 9.6 0.7 12.8 3.3" stroke="currentColor" stroke-width="1.45" stroke-linecap="round"/>
                                <path d="M3.4 5.7C5.4 4.1 8.6 4.1 10.6 5.7" stroke="currentColor" stroke-width="1.45" stroke-linecap="round"/>
                                <circle cx="7" cy="8.3" r="1.25" fill="currentColor"/>
                            </svg>
                            <!-- iOS Battery -->
                            <svg width="20" height="10" viewBox="0 0 22 11" fill="none">
                                <rect x="0.75" y="0.9" width="18" height="9.2" rx="2.5" stroke="currentColor" stroke-opacity="0.42" stroke-width="1.1"/>
                                <rect x="2.2" y="2.35" width="14.2" height="6.3" rx="1.4" fill="currentColor"/>
                                <path d="M20.2 3.8V7.2C20.9 6.9 21.3 6.25 21.3 5.5C21.3 4.75 20.9 4.1 20.2 3.8Z" fill="currentColor" fill-opacity="0.45"/>
                            </svg>
                        </div>
                    </div>

                    <!-- App Screen Viewport (Exact iPhone 15 Pro Max inner safe-area proportion) -->
                    <div class="ac-iphone-viewport">
                        {{ $slot }}
                    </div>

                    <!-- iOS Home Indicator (34pt safe area proportion) -->
                    <div class="ac-iphone-homebar" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </div>
@endif
