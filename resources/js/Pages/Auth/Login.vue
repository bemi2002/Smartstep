<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in | Smart Step" />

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

        <!-- Split Card Container: Left Image + Right Dark Blue Login Box -->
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

            <!-- RIGHT SIDE: Medium Dark Blue Login Box -->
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
                        Welcome back
                    </h2>
                    <p style="font-size: 13px; color: #93C5FD; margin: 0;">
                        Enter your credentials to access your dashboard.
                    </p>
                </div>

                <!-- Status Message -->
                <div
                    v-if="status"
                    style="
                        margin-bottom: 16px;
                        padding: 12px;
                        border-radius: 12px;
                        background-color: rgba(16, 185, 129, 0.12);
                        border: 1px solid rgba(16, 185, 129, 0.35);
                        color: #34D399;
                        font-size: 13px;
                        text-align: center;
                    "
                >
                    {{ status }}
                </div>

                <!-- Login Form -->
                <form @submit.prevent="submit" style="display: flex; flex-direction: column; gap: 18px;">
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
                            autofocus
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
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <label
                                for="password"
                                style="
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #BFDBFE;
                                    text-transform: uppercase;
                                    letter-spacing: 0.5px;
                                "
                            >
                                Password
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                style="font-size: 12px; color: #60A5FA; text-decoration: none;"
                            >
                                Forgot password?
                            </Link>
                        </div>
                        <input
                            id="password"
                            type="password"
                            v-model="form.password"
                            required
                            autocomplete="current-password"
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

                    <!-- Remember Me -->
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input
                            type="checkbox"
                            v-model="form.remember"
                            style="width: 16px; height: 16px; accent-color: #3B82F6; cursor: pointer;"
                        />
                        <span style="font-size: 13px; color: #BFDBFE;">Remember me</span>
                    </label>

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
                        {{ form.processing ? 'Authenticating...' : 'LOG IN' }}
                    </button>
                </form>

                <!-- Register Link -->
                <p style="text-align: center; font-size: 12px; color: #93C5FD; margin: 24px 0 0 0;">
                    New to Smart Step?
                    <Link :href="route('register')" style="color: #60A5FA; text-decoration: none; font-weight: 600;">
                        Create account
                    </Link>
                </p>
            </div>
        </div>
    </div>
</template>