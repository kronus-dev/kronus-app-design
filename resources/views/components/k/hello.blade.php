{{-- "Olá, Aníbal": the big greeting shown after sign-in (splash and the fade-out overlay use the same markup so they line up). --}}
<p {{ $attributes->class('k-hello text-center text-[44px] leading-[1.1] font-bold tracking-[-0.03em] break-words') }}>Olá, <span class="text-k-mint">{{ $currentUser->firstName() }}</span></p>
