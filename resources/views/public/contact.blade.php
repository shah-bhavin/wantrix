@extends('layouts.guest')

@section('title', 'Contact Us - '.config('wantrix.name'))

@section('body')

<div class="min-h-screen bg-white text-slate-800">

    {{-- Hero --}}
    <section class="bg-gradient-to-b from-brand-50 via-white to-white">
        <div class="mx-auto max-w-7xl px-4 py-20 text-center">

            <span
                class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-bold text-brand-700 shadow-sm ring-1 ring-brand-100">
                <i data-lucide="headset" class="h-4 w-4"></i>
                Contact Our Team
            </span>

            <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-wa-dark sm:text-5xl lg:text-6xl">
                Get in <span class="text-brand-600">Touch</span> With Us
            </h1>

            <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-600">
                Have questions about our WhatsApp Business Platform?
                We are here to help you get started and grow your business.
            </p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="#contact-form" class="btn btn-primary !px-7 !py-3">
                    Send a Message
                </a>

                <a href="https://wa.me/917405217574" target="_blank" rel="noopener noreferrer"
                    class="btn btn-secondary !px-7 !py-3">
                    <i data-lucide="message-circle" class="mr-2 inline h-4 w-4"></i>
                    WhatsApp Us
                </a>
            </div>

        </div>
    </section>

    {{-- Contact Cards --}}
    <section class="mx-auto max-w-7xl px-4 py-12">
        <div class="grid gap-6 md:grid-cols-3">

            <div
                class="rounded-2xl border border-slate-200 p-8 text-center transition hover:-translate-y-1 hover:shadow-lg">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <i data-lucide="mail" class="h-7 w-7"></i>
                </div>
                <h3 class="mt-5 text-lg font-bold text-wa-dark">Email Us</h3>
                <p class="mt-2 text-sm text-slate-500">Send us your enquiry anytime.</p>
                <a href="mailto:info@antrixwebsolution.com"
                    class="mt-4 block break-all text-sm font-bold text-brand-600">
                    info@antrixwebsolution.com
                </a>
            </div>

            <div
                class="rounded-2xl border border-slate-200 p-8 text-center transition hover:-translate-y-1 hover:shadow-lg">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <i data-lucide="phone" class="h-7 w-7"></i>
                </div>
                <h3 class="mt-5 text-lg font-bold text-wa-dark">Call Us</h3>
                <p class="mt-2 text-sm text-slate-500">Talk directly with our team.</p>
                <a href="tel:+917405217574" class="mt-4 block text-sm font-bold text-brand-600">
                    +91 7405217574
                </a>
            </div>

            <div
                class="rounded-2xl border border-slate-200 p-8 text-center transition hover:-translate-y-1 hover:shadow-lg">
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i data-lucide="message-circle" class="h-7 w-7"></i>
                </div>
                <h3 class="mt-5 text-lg font-bold text-wa-dark">WhatsApp</h3>
                <p class="mt-2 text-sm text-slate-500">Chat with us directly.</p>
                <a href="https://wa.me/917405217574" target="_blank" rel="noopener noreferrer"
                    class="mt-4 block text-sm font-bold text-emerald-600">
                    Start WhatsApp Chat
                </a>
            </div>

        </div>
    </section>

    {{-- Contact Form --}}
    {{-- <section id="contact-form" class="bg-slate-50 py-20">
        <div class="mx-auto grid max-w-7xl items-start gap-12 px-4 lg:grid-cols-2">

            <div>
                <span class="text-sm font-bold uppercase tracking-wider text-brand-600">
                    Get in Touch
                </span>

                <h2 class="mt-3 text-3xl font-extrabold text-wa-dark sm:text-4xl">
                    Let's Talk About Your Business
                </h2>

                <p class="mt-5 leading-relaxed text-slate-600">
                    Whether you need product information, technical
                    assistance, pricing details or partnership opportunities,
                    our team is ready to assist you.
                </p>

                <div class="mt-10 space-y-7">

                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                            <i data-lucide="mail" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-wa-dark">Email Address</h4>
                            <p class="mt-1 text-sm text-slate-500">
                                info@antrixwebsolution.com
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                            <i data-lucide="phone" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-wa-dark">Phone Number</h4>
                            <p class="mt-1 text-sm text-slate-500">
                                +91 7405217574
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                            <i data-lucide="clock" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-wa-dark">Business Hours</h4>
                            <p class="mt-1 text-sm text-slate-500">
                                Monday - Saturday
                            </p>
                            <p class="text-sm text-slate-500">
                                10:00 AM - 7:00 PM IST
                            </p>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Form --}}
            {{--<div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-9">

                <h3 class="text-2xl font-extrabold text-wa-dark">
                    Send Us a Message
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Fill out the form below and our team will contact you.
                </p>

                @if(session('success'))
                <div class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-700">
                    {{ session('success') }}
                </div>
                @endif

                @if($errors->any())
                <div class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('contact.submit') }}" method="POST" class="mt-7 space-y-5">

                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Full Name *
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" required maxlength="100"
                                placeholder="Enter your name"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Email Address *
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                                placeholder="Enter your email"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                        </div>

                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Phone Number
                            </label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20"
                                placeholder="+91 XXXXX XXXXX"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Subject *
                            </label>
                            <select name="subject" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                                <option value="">Select Subject</option>
                                @foreach([
                                'General Enquiry',
                                'Sales Enquiry',
                                'Technical Support',
                                'Billing & Pricing',
                                'Partnership',
                                'Other'
                                ] as $subject)
                                <option value="{{ $subject }}" @selected(old('subject')==$subject)>
                                    {{ $subject }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Message *
                        </label>
                        <textarea name="message" rows="5" required maxlength="5000"
                            placeholder="Write your message here..."
                            class="w-full resize-none rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary flex w-full items-center justify-center gap-2 !py-3.5">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        Submit Enquiry
                    </button>

                    <p class="text-center text-xs text-slate-400">
                        Your information is safe and secure with us.
                    </p>

                </form>

            </div>

        </div>
    </section>--}}


    <section id="contact-form" class="relative overflow-hidden bg-slate-50 py-20">

        <div class="mx-auto max-w-7xl px-4">

            <div class="grid items-center gap-14 lg:grid-cols-2">

                {{-- Left Content --}}
                <div>

                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-brand-700">
                        <i data-lucide="headset" class="h-4 w-4"></i>
                        Contact Our Team
                    </span>

                    <h2
                        class="mt-6 text-3xl font-extrabold leading-tight tracking-tight text-wa-dark sm:text-4xl lg:text-5xl">
                        Let's Build Something
                        <span class="text-brand-600">Amazing Together.</span>
                    </h2>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600">
                        Have questions about our WhatsApp Business Platform?
                        Need help with integration, pricing or technical support?
                        We're just a message away. Connect with our team and
                        let's find the right solution for your business.
                    </p>

                    {{-- Contact Details --}}
                    <div class="mt-10 space-y-5">

                        {{-- Email --}}
                        <a href="mailto:info@antrixwebsolution.com"
                            class="group flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-lg">

                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <i data-lucide="mail" class="h-6 w-6"></i>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                    Email Address
                                </div>
                                <div class="mt-1 break-all text-base font-bold text-wa-dark">
                                    info@antrixwebsolution.com
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Send us your business enquiries.
                                </div>
                            </div>

                            <i data-lucide="arrow-up-right"
                                class="h-5 w-5 shrink-0 text-slate-400 transition group-hover:text-brand-600"></i>

                        </a>

                        {{-- Phone --}}
                        <a href="tel:+917405217574"
                            class="group flex items-center gap-5 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-lg">

                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <i data-lucide="phone" class="h-6 w-6"></i>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                    Phone Number
                                </div>
                                <div class="mt-1 text-base font-bold text-wa-dark">
                                    +91 7405217574
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Speak directly with our team.
                                </div>
                            </div>

                            <i data-lucide="arrow-up-right"
                                class="h-5 w-5 shrink-0 text-slate-400 transition group-hover:text-brand-600"></i>

                        </a>

                    </div>

                    {{-- Business Hours --}}
                    <div class="mt-6 flex items-center gap-4 rounded-2xl bg-wa-dark p-5 text-white">

                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-wa-green text-wa-dark">
                            <i data-lucide="clock" class="h-6 w-6"></i>
                        </div>

                        <div>
                            <div class="font-bold">
                                Business Hours
                            </div>
                            <p class="mt-1 text-sm text-slate-300">
                                Monday - Saturday
                            </p>
                            <p class="text-sm font-semibold text-wa-green">
                                10:00 AM - 7:00 PM IST
                            </p>
                        </div>

                    </div>

                </div>

                {{-- Right Content --}}
                <div class="relative">

                    {{-- Background Decoration --}}
                    <div
                        class="absolute -inset-5 rounded-[2rem] bg-gradient-to-br from-brand-200/60 via-emerald-100/40 to-transparent blur-2xl">
                    </div>

                    <div
                        class="relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-7 shadow-xl sm:p-10">

                        {{-- Top Heading --}}
                        <div class="flex items-center justify-between">

                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">
                                    Let's Connect
                                </span>

                                <h3 class="mt-2 text-2xl font-extrabold text-wa-dark sm:text-3xl">
                                    How Can We Help?
                                </h3>
                            </div>

                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                                <i data-lucide="messages-square" class="h-7 w-7"></i>
                            </div>

                        </div>

                        <p class="mt-4 text-sm leading-relaxed text-slate-500">
                            Choose the type of assistance you need.
                            Our team is happy to help you with every step.
                        </p>

                        {{-- Support Options --}}
                        <div class="mt-8 space-y-4">

                            <div class="flex items-start gap-4 rounded-xl bg-slate-50 p-4">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                                    <i data-lucide="rocket" class="h-5 w-5"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold text-wa-dark">
                                        Product & Sales Enquiries
                                    </h4>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                                        Explore features, pricing and solutions
                                        for your business.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4 rounded-xl bg-slate-50 p-4">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                                    <i data-lucide="settings" class="h-5 w-5"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold text-wa-dark">
                                        Technical Assistance
                                    </h4>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                                        Get help with account setup, integrations
                                        and platform-related issues.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4 rounded-xl bg-slate-50 p-4">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                                    <i data-lucide="handshake" class="h-5 w-5"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold text-wa-dark">
                                        Business Partnerships
                                    </h4>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                                        Interested in collaborating with us?
                                        Let's discuss opportunities.
                                    </p>
                                </div>
                            </div>

                        </div>

                        {{-- WhatsApp CTA --}}
                        <div class="mt-8 rounded-2xl bg-gradient-to-r from-[#075e54] to-[#128c7e] p-6 text-white">

                            <div class="flex items-center gap-3">

                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                    <i data-lucide="message-circle" class="h-7 w-7"></i>
                                </div>

                                <div>
                                    <h4 class="font-bold">
                                        Prefer WhatsApp?
                                    </h4>
                                    <p class="mt-1 text-xs text-emerald-100">
                                        Connect with us directly.
                                    </p>
                                </div>

                            </div>

                            <a href="https://wa.me/917405217574" target="_blank" rel="noopener noreferrer"
                                class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-[#075e54] transition hover:bg-emerald-50">

                                <i data-lucide="message-circle" class="h-5 w-5"></i>
                                Start a WhatsApp Conversation
                                <i data-lucide="arrow-up-right" class="h-4 w-4"></i>

                            </a>

                        </div>

                        {{-- Bottom Note --}}
                        <div class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-400">
                            <i data-lucide="shield-check" class="h-4 w-4 text-brand-600"></i>
                            We're committed to helping your business succeed.
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    {{-- FAQ --}}
    <section class="mx-auto max-w-3xl px-4 py-20" x-data="{ open: 1 }">

        <div class="text-center">
            <span class="text-sm font-bold uppercase tracking-wider text-brand-600">
                FAQ
            </span>
            <h2 class="mt-3 text-3xl font-extrabold text-wa-dark">
                Frequently Asked Questions
            </h2>
        </div>

        <div class="mt-10 divide-y rounded-2xl border border-slate-200">

            @foreach([
            ['How can I contact your team?', 'You can contact us through email, phone, WhatsApp or our contact form.'],
            ['How quickly will I get a response?', 'Our team aims to respond to your enquiry as soon as possible during
            business hours.'],
            ['Can I request a product demo?', 'Yes. Send us an enquiry and mention that you are interested in a product
            demonstration.'],
            ['Do you provide technical support?', 'Yes. We provide assistance with account setup, WhatsApp integration,
            billing and technical queries.'],
            ] as $i => [$question, $answer])

            <div>
                <button type="button" @click="open = open === {{ $i + 1 }} ? 0 : {{ $i + 1 }}"
                    class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-wa-dark">

                    {{ $question }}

                    <i data-lucide="chevron-down" class="h-5 w-5 shrink-0 transition"
                        :class="open === {{ $i + 1 }} ? 'rotate-180' : ''"></i>
                </button>

                <p x-show="open === {{ $i + 1 }}" x-cloak class="px-6 pb-5 text-sm leading-relaxed text-slate-600">
                    {{ $answer }}
                </p>
            </div>

            @endforeach

        </div>
    </section>

    {{-- CTA --}}
    <section class="bg-wa-dark py-16 text-center text-white">
        <div class="mx-auto max-w-3xl px-4">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-wa-green text-wa-dark">
                <i data-lucide="message-circle" class="h-7 w-7"></i>
            </div>

            <h2 class="mt-6 text-3xl font-extrabold">
                Ready to Grow Your Business?
            </h2>

            <p class="mt-4 text-slate-300">
                Let's connect and find the right solution for your business.
            </p>

            <a href="https://wa.me/917405217574" target="_blank" rel="noopener noreferrer"
                class="btn btn-primary mt-7 inline-flex !px-8 !py-3.5">
                Chat With Our Team
            </a>

        </div>
    </section>

</div>

@endsection