@props(['note', 'title' => 'Enter your details', 'intro' => null, 'submit' => 'Continue'])

<section class="screen gap-8" data-screen="details" hidden>
    <img src="{{ asset('images/logo.png') }}" alt="" class="h-44">
    <div class="flex flex-col gap-4 text-center">
        <h2 class="font-display text-6xl">{{ $title }}</h2>
        @if ($intro)
            <p class="text-3xl text-cream/80">{{ $intro }}</p>
        @endif
    </div>

    <form id="details-form" class="flex w-full grow flex-col gap-8" novalidate autocomplete="off">
        <div class="field flex flex-col gap-3">
            <label for="name" class="text-3xl font-semibold">Name</label>
            <input id="name" name="name" type="text" inputmode="none" maxlength="60" autocomplete="off" spellcheck="false" data-keyboard="name" aria-describedby="name-error">
            <p id="name-error" class="text-2xl font-semibold text-[#ffb4ab]" role="alert" hidden></p>
        </div>
        <div class="field flex flex-col gap-3">
            <label for="whatsapp" class="text-3xl font-semibold">WhatsApp number</label>
            <input id="whatsapp" name="whatsapp" type="text" inputmode="none" maxlength="20" autocomplete="off" placeholder="077 123 4567" data-keyboard="phone" aria-describedby="whatsapp-error">
            <p id="whatsapp-error" class="text-2xl font-semibold text-[#ffb4ab]" role="alert" hidden></p>
        </div>
        <div class="field flex flex-col gap-3">
            <label for="bill_number" class="text-3xl font-semibold">Bill number <span class="font-normal text-cream/70">(bills of LKR {{ number_format(config('kiosk.minimum_bill')) }} or more)</span></label>
            <input id="bill_number" name="bill_number" type="text" inputmode="none" maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false" data-keyboard="bill" aria-describedby="bill_number-error">
            <p id="bill_number-error" class="text-2xl font-semibold text-[#ffb4ab]" role="alert" hidden></p>
        </div>

        <p id="form-error" class="text-center text-2xl font-semibold text-[#ffb4ab]" role="alert" hidden></p>

        <div id="keyboard" class="keyboard mt-auto"></div>

        <p class="text-center text-xl text-cream/70">{{ $note }}</p>

        <div class="flex gap-6">
            <button type="button" class="btn btn-quiet" data-go="welcome">Cancel</button>
            <button type="submit" class="btn btn-primary grow">{{ $submit }}</button>
        </div>
    </form>
</section>
