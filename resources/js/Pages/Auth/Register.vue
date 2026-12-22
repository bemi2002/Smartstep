<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register | Smart Step" />

    <div
        style="
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px;
            box-sizing: border-box;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background-color: #05070A;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            color: #F3F4F6;
            position: relative;
            overflow: hidden;
        "
    >
        <!-- Ambient Blue Glow Orbs on Black Background -->
        <div
            style="
                position: absolute;
                top: -10%;
                left: -10%;
                width: 450px;
                height: 450px;
                background-color: rgba(37, 99, 235, 0.2);
                border-radius: 9999px;
                filter: blur(130px);
                pointer-events: none;
            "
        ></div>
        <div
            style="
                position: absolute;
                bottom: -10%;
                right: -10%;
                width: 450px;
                height: 450px;
                background-color: rgba(6, 182, 212, 0.14);
                border-radius: 9999px;
                filter: blur(130px);
                pointer-events: none;
            "
        ></div>

        <!-- Split Container: Left Image + Right Dark Blue Register Box -->
        <div
            style="
                width: 100%;
                max-width: 1020px;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
                align-items: center;
                gap: 40px;
                position: relative;
                z-index: 10;
            "
        >
            <!-- LEFT SIDE: Big Smart Shoe Image -->
            <div
                style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 24px;
                "
            >
                <img
                    src="/Smartshoe1.png"
                    alt="Smart Step Shoe"
                    style="
                        width: 100%;
                        max-width: 420px;
                        height: auto;
                        object-fit: contain;
                        filter: drop-shadow(0 0 35px rgba(59, 130, 246, 0.55));
                    "
                />
            </div>

            <!-- RIGHT SIDE: Medium Dark Blue Register Box -->
            <div
                style="
                    width: 100%;
                    max-width: 440px;
                    margin: 0 auto;
                    border-radius: 24px;
                    padding: 40px;
                    box-sizing: border-box;
                    background-color: #132347;
                    border: 1px solid #244080;
                    box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.85), 0 0 30px -5px rgba(37, 99, 235, 0.25);
                "
            >
                <!-- Welcome Text -->
                <div style="margin-bottom: 28px; text-align: center;">
                    <h2 style="font-size: 24px; font-weight: 700; color: #ffffff; margin: 0 0 6px 0;">
                        Create your account
                    </h2>
                    <p style="font-size: 13px; color: #93C5FD; margin: 0;">
                        Join Smart Step and start tracking your gait.
                    </p>
                </div>

                <!-- Register Form -->
                <form @submit.prevent="submit" style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Name -->
                    <div>
                        <label
                            for="name"
                            style="
                                display: block;
                                font-size: 11px;
                                font-weight: 600;
                                color: #BFDBFE;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                margin-bottom: 8px;
                            "
                        >
                            Full Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            v-model="form.name"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="John Doe"
                            style="
                                width: 100%;
                                padding: 13px 14px;
                                border-radius: 12px;
                                background-color: #0B1630;
                                border: 1px solid #2B478B;
                                color: #ffffff;
                                font-size: 14px;
                                outline: none;
                                box-sizing: border-box;
                                transition: border-color 0.2s;
                            "
                            @focus="$event.target.style.borderColor = '#60A5FA'"
                            @blur="$event.target.style.borderColor = '#2B478B'"
                        />
                        <p v-if="form.errors.name" style="margin-top: 6px; font-size: 12px; color: #F87171;">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label
                            for="email"
                            style="
                                display: block;
                                font-size: 11px;
                                font-weight: 600;
                                color: #BFDBFE;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                margin-bottom: 8px;
                            "
                        >
                            Email Address
                        </label>
                        <input
                            id="email"
                            type="email"
                            v-model="form.email"
                            required
                            autocomplete="username"
                            placeholder="admin@gmail.com"
                            style="
                                width: 100%;
                                padding: 13px 14px;
                                border-radius: 12px;
                                background-color: #0B1630;
                                border: 1px solid #2B478B;
                                color: #ffffff;
                                font-size: 14px;
                                outline: none;
                                box-sizing: border-box;
                                transition: border-color 0.2s;
                            "
                            @focus="$event.target.style.borderColor = '#60A5FA'"
                            @blur="$event.target.style.borderColor = '#2B478B'"
                        />
                        <p v-if="form.errors.email" style="margin-top: 6px; font-size: 12px; color: #F87171;">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label
                            for="password"
                            style="
                                display: block;
                                font-size: 11px;
                                font-weight: 600;
                                color: #BFDBFE;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                margin-bottom: 8px;
                            "
                        >
                            Password
                        </label>
                        <input
                            id="password"
                            type="password"
                            v-model="form.password"
                            required
                            autocomplete="new-password"
                            placeholder="••••••••••••"
                            style="
                                width: 100%;
                                padding: 13px 14px;
                                border-radius: 12px;
                                background-color: #0B1630;
                                border: 1px solid #2B478B;
                                color: #ffffff;
                                font-size: 14px;
                                outline: none;
                                box-sizing: border-box;
                                transition: border-color 0.2s;
                            "
                            @focus="$event.target.style.borderColor = '#60A5FA'"
                            @blur="$event.target.style.borderColor = '#2B478B'"
                        />
                        <p v-if="form.errors.password" style="margin-top: 6px; font-size: 12px; color: #F87171;">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label
                            for="password_confirmation"
                            style="
                                display: block;
                                font-size: 11px;
                                font-weight: 600;
                                color: #BFDBFE;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                margin-bottom: 8px;
                            "
                        >
                            Confirm Password
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            v-model="form.password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="••••••••••••"
                            style="
                                width: 100%;
                                padding: 13px 14px;
                                border-radius: 12px;
                                background-color: #0B1630;
                                border: 1px solid #2B478B;
                                color: #ffffff;
                                font-size: 14px;
                                outline: none;
                                box-sizing: border-box;
                                transition: border-color 0.2s;
                            "
                            @focus="$event.target.style.borderColor = '#60A5FA'"
                            @blur="$event.target.style.borderColor = '#2B478B'"
                        />
                        <p v-if="form.errors.password_confirmation" style="margin-top: 6px; font-size: 12px; color: #F87171;">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        :style="{
                            width: '100%',
                            padding: '14px',
                            borderRadius: '12px',
                            border: 'none',
                            background: 'linear-gradient(90deg, #2563EB 0%, #3B82F6 100%)',
                            color: '#ffffff',
                            fontWeight: '600',
                            fontSize: '14px',
                            cursor: form.processing ? 'not-allowed' : 'pointer',
                            opacity: form.processing ? 0.6 : 1,
                            boxShadow: '0 10px 25px -5px rgba(37, 99, 235, 0.55)',
                            marginTop: '4px',
                            transition: 'transform 0.15s ease',
                        }"
                    >
                        {{ form.processing ? 'Creating account...' : 'REGISTER' }}
                    </button>
                </form>

                <!-- Login Link -->
                <p style="text-align: center; font-size: 12px; color: #93C5FD; margin: 24px 0 0 0;">
                    Already registered?
                    <Link :href="route('login')" style="color: #60A5FA; text-decoration: none; font-weight: 600;">
                        Log in
                    </Link>
                </p>
            </div>
        </div>
    </div>
</template>