<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: { type: String },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent'
);
</script>

<template>
    <Head title="Email Verification | Smart Step" />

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
        <div style="position: absolute; top: -10%; left: -10%; width: 450px; height: 450px; background-color: rgba(37, 99, 235, 0.2); border-radius: 9999px; filter: blur(130px); pointer-events: none;"></div>
        <div style="position: absolute; bottom: -10%; right: -10%; width: 450px; height: 450px; background-color: rgba(6, 182, 212, 0.14); border-radius: 9999px; filter: blur(130px); pointer-events: none;"></div>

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
            <div style="display: flex; align-items: center; justify-content: center; padding: 24px;">
                <img
                    src="/Smartshoe1.png"
                    alt="Smart Step Shoe"
                    style="width: 100%; max-width: 420px; height: auto; object-fit: contain; filter: drop-shadow(0 0 35px rgba(59, 130, 246, 0.55));"
                />
            </div>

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
                <div style="margin-bottom: 24px; text-align: center;">
                    <h2 style="font-size: 24px; font-weight: 700; color: #ffffff; margin: 0 0 6px 0;">
                        Verify Your Email
                    </h2>
                    <p style="font-size: 13px; color: #93C5FD; margin: 0; line-height: 1.5;">
                        Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed you.
                    </p>
                </div>

                <div
                    v-if="verificationLinkSent"
                    style="margin-bottom: 16px; padding: 12px; border-radius: 12px; background-color: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); color: #34D399; font-size: 13px; text-align: center;"
                >
                    A new verification link has been sent to the email address you provided during registration.
                </div>

                <form @submit.prevent="submit" style="display: flex; flex-direction: column; gap: 14px;">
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
                        }"
                    >
                        {{ form.processing ? 'Sending...' : 'RESEND VERIFICATION EMAIL' }}
                    </button>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        style="
                            width: 100%;
                            padding: 13px;
                            border-radius: 12px;
                            background-color: rgba(0, 0, 0, 0.35);
                            border: 1px solid #2B478B;
                            color: #BFDBFE;
                            font-size: 12px;
                            font-weight: 600;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                            cursor: pointer;
                            text-align: center;
                        "
                    >
                        Log Out
                    </Link>
                </form>
            </div>
        </div>
    </div>
</template>