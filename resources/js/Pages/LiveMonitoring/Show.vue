
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    session: {
        type: Object,
        required: true,
    },
    gaitEvents: {
        type: Array,
        default: () => [],
    },
});

const formatEventTime = (value) => {
    if (!value) return 'Unknown time';

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleTimeString();
};

const readings = ref({
    heel: 10,
    bigToe: 5,
    met1: 10,
    met5: 5,
    heartRate: 78,
    temperature: 32.5,
    ax: 0.12,
    ay: 0.25,
    az: 1.02,
    gx: 0.10,
    gy: 0.20,
    gz: 0.34,
    battery: 92,
    steps: 0,
});

const fogDetected = ref(false);
const connectionStatus = ref('Connected');
const saveStatus = ref('Waiting for first reading...');
const saveError = ref('');

const detectedEvents = ref(
    props.gaitEvents.map(event => ({
        id: event.id,
        type: event.type,
        time: formatEventTime(event.started_at),
        payload: event.payload ?? {},
        duration_ms: event.duration_ms,
        saved: true,
    }))
);

const eventSaveStatus = ref('Waiting for gait events...');

const fallTestRunning = ref(false);
const fallStatus = ref('Ready for fall simulation');
const fallStage = ref('Ready');

let simulationTimer = null;
let telemetryTimer = null;
let fogTimer = null;

let stepCount = 0;
let currentPhase = 'swing';
let phaseStartedAt = Date.now();
let lastFogEventAt = 0;
let phaseTransitionInProgress = false;
let telemetrySaving = false;
let componentUnmounted = false;

// FOG duration tracking
let fogEpisodeStartedAt = null;
let fogEventSaving = false;

const SAMPLE_INTERVAL = 100;
const TELEMETRY_INTERVAL = 500;

const HEEL_CONTACT_MS = 150;
const MID_STANCE_MS = 250;
const TOE_OFF_MS = 150;
const SWING_MS = 450;

const SIMULATED_STANCE_DURATION =
    HEEL_CONTACT_MS + MID_STANCE_MS;

const pressureSensors = computed(() => [
    { name: 'Heel', value: readings.value.heel },
    { name: 'Big Toe', value: readings.value.bigToe },
    { name: '1st Metatarsal', value: readings.value.met1 },
    { name: '5th Metatarsal', value: readings.value.met5 },
]);

const suspectedFallCount = computed(() =>
    detectedEvents.value.filter(
        event => event.type === 'suspected_fall'
    ).length
);

const fogEvents = computed(() =>
    detectedEvents.value.filter(
        event => event.type === 'fog' &&
            Number.isFinite(Number(event.duration_ms)) &&
            event.duration_ms !== null
    )
);

const stanceEvents = computed(() =>
    detectedEvents.value.filter(
        event => event.type === 'toe_off' &&
            Number.isFinite(Number(event.duration_ms)) &&
            event.duration_ms !== null
    )
);

const averageFogDuration = computed(() => {
    if (!fogEvents.value.length) return 0;

    const total = fogEvents.value.reduce(
        (sum, event) => sum + Number(event.duration_ms),
        0
    );

    return total / fogEvents.value.length;
});

const longestFogDuration = computed(() => {
    if (!fogEvents.value.length) return 0;

    return Math.max(
        ...fogEvents.value.map(event => Number(event.duration_ms))
    );
});

const averageStanceDuration = computed(() => {
    if (!stanceEvents.value.length) return 0;

    const total = stanceEvents.value.reduce(
        (sum, event) => sum + Number(event.duration_ms),
        0
    );

    return total / stanceEvents.value.length;
});

const formatDuration = (milliseconds) => {
    if (!Number.isFinite(milliseconds) || milliseconds <= 0) {
        return '0.00 s';
    }

    return `${(milliseconds / 1000).toFixed(2)} s`;
};

const randomValue = (min, max) => {
    return Math.floor(min + Math.random() * (max - min + 1));
};

const wait = (milliseconds) => {
    return new Promise(resolve => setTimeout(resolve, milliseconds));
};

const getCurrentPhaseDuration = () => {
    switch (currentPhase) {
        case 'heel_contact':
            return HEEL_CONTACT_MS;
        case 'mid_stance':
            return MID_STANCE_MS;
        case 'toe_off':
            return TOE_OFF_MS;
        default:
            return SWING_MS;
    }
};

const saveEvent = async (type, payload = {}, durationMs = null) => {
    if (props.session.ended_at) return false;

    const eventPayload = {
        type,
        started_at: new Date().toISOString(),
        payload,
    };

    if (durationMs !== null) {
        eventPayload.duration_ms = Math.round(durationMs);
    }

    try {
        const response = await axios.post(
            route('gait-events.store', props.session.id),
            eventPayload
        );

        const savedEvent = response.data?.event;

        detectedEvents.value.unshift({
            id: savedEvent?.id ?? null,
            type,
            time: savedEvent?.started_at
                ? formatEventTime(savedEvent.started_at)
                : new Date().toLocaleTimeString(),
            payload,
            duration_ms: durationMs !== null
                ? Math.round(durationMs)
                : null,
            saved: true,
        });

        detectedEvents.value = detectedEvents.value.slice(0, 20);
        eventSaveStatus.value = 'Gait events saved successfully';

        return true;
    } catch (error) {
        console.error('Gait event saving failed:', error);

        eventSaveStatus.value =
            error.response?.data?.message ||
            'Could not save gait event.';

        return false;
    }
};

const advanceWalkingPhase = async () => {
    if (phaseTransitionInProgress || fallTestRunning.value) return;

    phaseTransitionInProgress = true;

    try {
        const now = Date.now();

        if (currentPhase === 'swing') {
            currentPhase = 'heel_contact';
            phaseStartedAt = now;

            stepCount++;
            readings.value.steps = stepCount;

            await saveEvent('heel_strike', {
                heel_pressure: readings.value.heel,
                detection_method: 'simulated_gait_cycle',
            });

            await saveEvent('step', {
                step_number: stepCount,
                detection_method: 'simulated_gait_cycle',
            });

            return;
        }

        if (currentPhase === 'heel_contact') {
            currentPhase = 'mid_stance';
            phaseStartedAt = now;
            return;
        }

        if (currentPhase === 'mid_stance') {
            currentPhase = 'toe_off';
            phaseStartedAt = now;

            await saveEvent(
                'toe_off',
                {
                    toe_pressure: readings.value.bigToe,
                    detection_method: 'simulated_gait_cycle',
                    duration_description: 'Fixed simulated stance duration',
                },
                SIMULATED_STANCE_DURATION
            );

            return;
        }

        currentPhase = 'swing';
        phaseStartedAt = now;

    } finally {
        phaseTransitionInProgress = false;
    }
};

const updateReadings = () => {
    if (fallTestRunning.value) return;

    const now = Date.now();
    const elapsed = now - phaseStartedAt;

    if (
        elapsed >= getCurrentPhaseDuration() &&
        !phaseTransitionInProgress
    ) {
        advanceWalkingPhase();
    }

    if (currentPhase === 'heel_contact') {
        readings.value.heel = randomValue(75, 95);
        readings.value.bigToe = randomValue(5, 20);
        readings.value.met1 = randomValue(20, 40);
        readings.value.met5 = randomValue(10, 25);
    } else if (currentPhase === 'mid_stance') {
        readings.value.heel = randomValue(45, 65);
        readings.value.bigToe = randomValue(35, 55);
        readings.value.met1 = randomValue(60, 85);
        readings.value.met5 = randomValue(35, 55);
    } else if (currentPhase === 'toe_off') {
        readings.value.heel = randomValue(5, 20);
        readings.value.bigToe = randomValue(5, 20);
        readings.value.met1 = randomValue(20, 40);
        readings.value.met5 = randomValue(5, 20);
    } else {
        readings.value.heel = randomValue(0, 10);
        readings.value.bigToe = randomValue(0, 10);
        readings.value.met1 = randomValue(0, 10);
        readings.value.met5 = randomValue(0, 10);
    }

    readings.value.heartRate = randomValue(75, 95);

    readings.value.temperature = Number(
        (31 + Math.random() * 3).toFixed(1)
    );

    readings.value.ax = Number(
        (Math.random() * 2 - 1).toFixed(2)
    );

    readings.value.ay = Number(
        (Math.random() * 2 - 1).toFixed(2)
    );

    readings.value.az = Number(
        (0.5 + Math.random() * 1.5).toFixed(2)
    );

    readings.value.gx = Number(
        (Math.random() * 2 - 1).toFixed(2)
    );

    readings.value.gy = Number(
        (Math.random() * 2 - 1).toFixed(2)
    );

    readings.value.gz = Number(
        (Math.random() * 2 - 1).toFixed(2)
    );

    readings.value.battery = Math.max(
        10,
        readings.value.battery - 0.0005
    );
};

// Save a FOG event when a detected episode ends.
const detectGaitEvents = async () => {
    if (fallTestRunning.value || props.session.ended_at) return;

    const now = Date.now();

    if (fogDetected.value) {
        if (fogEpisodeStartedAt === null) {
            fogEpisodeStartedAt = now;
        }

        return;
    }

    if (
        fogEpisodeStartedAt !== null &&
        !fogEventSaving
    ) {
        const startedAt = fogEpisodeStartedAt;
        const duration = now - startedAt;

        fogEpisodeStartedAt = null;
        fogEventSaving = true;

        try {
            if (duration > 0) {
                await saveEvent(
                    'fog',
                    {
                        detection_method: 'simulated_episode_duration',
                        episode_duration_ms: duration,
                        note: 'Simulated FOG episode. Not clinically validated.',
                    },
                    duration
                );
            }
        } finally {
            fogEventSaving = false;
        }
    }
};

const simulateFall = async () => {
    if (
        props.session.ended_at ||
        fallTestRunning.value
    ) {
        return;
    }

    fallTestRunning.value = true;
    fallStatus.value = 'Fall simulation in progress...';

    try {
        fallStage.value = 'Impact detected';

        readings.value.ax = 2.8;
        readings.value.ay = 1.9;
        readings.value.az = 0.4;

        readings.value.gx = 2.5;
        readings.value.gy = 1.8;
        readings.value.gz = 2.2;

        readings.value.heel = 0;
        readings.value.bigToe = 0;
        readings.value.met1 = 0;
        readings.value.met5 = 0;

        await wait(700);

        if (componentUnmounted) return;

        fallStage.value = 'Checking post-impact inactivity';

        readings.value.ax = 0.02;
        readings.value.ay = 0.01;
        readings.value.az = 0.03;

        readings.value.gx = 0.01;
        readings.value.gy = 0.01;
        readings.value.gz = 0.02;

        readings.value.heel = 0;
        readings.value.bigToe = 0;
        readings.value.met1 = 0;
        readings.value.met5 = 0;

        await wait(1800);

        if (componentUnmounted) return;

        fallStage.value = 'Saving suspected fall event';

        const saved = await saveEvent('suspected_fall', {
            detection_method: 'controlled_demo_simulation',
            impact_detected: true,
            post_impact_inactivity_detected: true,
            simulated: true,
            note: 'Demonstration only. Not a real sensor-based determination.',
        });

        if (saved) {
            fallStatus.value =
                'Suspected fall event saved. Critical alert created.';
            fallStage.value = 'Suspected fall alert saved';
        } else {
            fallStatus.value =
                'Could not save the suspected fall event. Check the connection.';
            fallStage.value = 'Saving failed';
        }

    } catch (error) {
        console.error('Fall simulation failed:', error);

        fallStatus.value = 'Fall simulation failed.';
        fallStage.value = 'Error';

    } finally {
        fallTestRunning.value = false;

        currentPhase = 'swing';
        phaseStartedAt = Date.now();
    }
};

const saveReadings = async () => {
    if (props.session.ended_at) {
        saveStatus.value = 'Session completed';
        return;
    }

    if (telemetrySaving) return;

    telemetrySaving = true;

    const payload = {
        fsr_heel: readings.value.heel,
        fsr_toe: readings.value.bigToe,
        fsr_met1: readings.value.met1,
        fsr_met5: readings.value.met5,

        ax: readings.value.ax,
        ay: readings.value.ay,
        az: readings.value.az,

        gx: readings.value.gx,
        gy: readings.value.gy,
        gz: readings.value.gz,

        hr: readings.value.heartRate,
        skin_temp_c: readings.value.temperature,
        battery_pct: Math.round(readings.value.battery),
    };

    try {
        saveStatus.value = 'Saving readings...';
        saveError.value = '';

        await axios.post(
            route('gait-sessions.telemetry.store', props.session.id),
            payload
        );

        saveStatus.value = 'Readings saved successfully';
        connectionStatus.value = 'Connected';

    } catch (error) {
        console.error('Telemetry saving failed:', error);

        connectionStatus.value = 'Connection error';
        saveStatus.value = 'Could not save readings';

        saveError.value =
            error.response?.data?.message ||
            'Unable to save sensor readings. Check your connection.';

    } finally {
        telemetrySaving = false;
    }
};

const simulateAndSave = async () => {
    if (fallTestRunning.value) return;

    updateReadings();
    await detectGaitEvents();
};

onMounted(() => {
    if (props.session.ended_at) {
        saveStatus.value = 'Session completed';
        return;
    }

    phaseStartedAt = Date.now();

    simulationTimer = setInterval(
        simulateAndSave,
        SAMPLE_INTERVAL
    );

    telemetryTimer = setInterval(
        saveReadings,
        TELEMETRY_INTERVAL
    );

    fogTimer = setInterval(() => {
        if (!fallTestRunning.value) {
            fogDetected.value = Math.random() > 0.97;
        }
    }, 1000);
});

onUnmounted(() => {
    componentUnmounted = true;

    if (simulationTimer) clearInterval(simulationTimer);
    if (telemetryTimer) clearInterval(telemetryTimer);
    if (fogTimer) clearInterval(fogTimer);
});
</script>

<template>
    <Head title="Live Gait Monitoring" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Live Gait Monitoring
                        </h1>

                        <p class="mt-1 text-sm text-gray-600">
                            Patient: {{ session.patient?.name ?? 'Unknown Patient' }}
                        </p>

                        <p class="text-sm text-gray-500">
                            Session #{{ session.id }}
                        </p>
                    </div>

                    <Link
                        :href="route('live-monitoring.index')"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Back to Monitoring
                    </Link>
                </div>

                <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4">
                    <p class="font-semibold text-amber-800">
                        DEMO MODE - SIMULATED SENSOR DATA
                    </p>

                    <p class="mt-1 text-sm text-amber-700">
                        Pressure readings and gait events are simulated.
                        They are not coming from physical SMARTSTEP sensors.
                    </p>
                </div>

                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Connection</p>
                        <p
                            class="mt-2 font-semibold"
                            :class="connectionStatus === 'Connected'
                                ? 'text-green-700'
                                : 'text-red-600'"
                        >
                            {{ connectionStatus }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Session Status</p>
                        <p class="mt-2 font-semibold text-green-700">
                            {{ session.ended_at ? 'Completed' : 'Active' }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Steps Detected</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ readings.steps }}
                        </p>
                    </div>
                </div>

                <div class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="font-bold text-gray-900">
                        Database Synchronization
                    </h2>

                    <p class="mt-2 text-sm text-gray-600">
                        {{ saveStatus }}
                    </p>

                    <p v-if="saveError" class="mt-2 text-sm text-red-600">
                        {{ saveError }}
                    </p>

                    <p class="mt-2 text-xs text-gray-400">
                        Sensor readings are submitted every 500 milliseconds.
                    </p>
                </div>

                <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="mb-5 text-lg font-bold text-gray-900">
                        Foot Pressure Distribution
                    </h2>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div v-for="sensor in pressureSensors" :key="sensor.name">
                            <div class="mb-2 flex justify-between">
                                <span class="text-sm font-medium text-gray-700">
                                    {{ sensor.name }}
                                </span>

                                <span class="text-sm font-bold text-green-700">
                                    {{ sensor.value }}%
                                </span>
                            </div>

                            <div class="h-3 overflow-hidden rounded-full bg-gray-100">
                                <div
                                    class="h-full rounded-full bg-green-600 transition-all duration-200"
                                    :style="{ width: sensor.value + '%' }"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Heart Rate</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ readings.heartRate }}
                            <span class="text-sm font-normal text-gray-500">BPM</span>
                        </p>
                        <p class="mt-2 text-xs text-gray-400">MAX30102 sensor</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Foot Temperature</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ readings.temperature }}°C
                        </p>
                        <p class="mt-2 text-xs text-gray-400">DS18B20 sensor</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Acceleration Z</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ readings.az }}
                        </p>
                        <p class="mt-2 text-xs text-gray-400">MPU6050 sensor</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Gyroscope Z</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ readings.gz }}
                        </p>
                        <p class="mt-2 text-xs text-gray-400">MPU6050 sensor</p>
                    </div>
                </div>

                <div
                    class="mb-6 rounded-xl border p-6 shadow-sm"
                    :class="fogDetected
                        ? 'border-red-300 bg-red-50'
                        : 'border-green-200 bg-white'"
                >
                    <h2 class="text-lg font-bold text-gray-900">
                        Freezing of Gait (FOG) Monitoring
                    </h2>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p
                                class="text-2xl font-bold"
                                :class="fogDetected ? 'text-red-700' : 'text-green-700'"
                            >
                                {{ fogDetected
                                    ? 'Possible FOG Event'
                                    : 'No FOG Event Detected' }}
                            </p>

                            <p class="mt-1 text-sm text-gray-500">
                                Random demonstration only. Not clinically validated.
                            </p>

                            <p
                                v-if="fogDetected && fogEpisodeStartedAt"
                                class="mt-2 text-sm font-semibold text-red-700"
                            >
                                Current episode:
                                {{ formatDuration(Date.now() - fogEpisodeStartedAt) }}
                            </p>
                        </div>

                        <span
                            class="rounded-full px-4 py-2 text-sm font-semibold"
                            :class="fogDetected
                                ? 'bg-red-100 text-red-700'
                                : 'bg-green-100 text-green-700'"
                        >
                            {{ fogDetected ? 'Attention' : 'Normal' }}
                        </span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-lg bg-white p-4 shadow-sm">
                            <p class="text-sm text-gray-500">
                                Average FOG Duration
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900">
                                {{ formatDuration(averageFogDuration) }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-4 shadow-sm">
                            <p class="text-sm text-gray-500">
                                Longest FOG Episode
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900">
                                {{ formatDuration(longestFogDuration) }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-4 shadow-sm">
                            <p class="text-sm text-gray-500">
                                Recorded FOG Episodes
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900">
                                {{ fogEvents.length }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        FOG durations are measured from simulated episode start
                        until the simulated detection ends.
                    </p>
                </div>

                <div class="mb-6 rounded-xl border border-red-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">
                                Fall Detection (Prototype)
                            </h2>

                            <p class="mt-1 text-sm text-gray-500">
                                Test the suspected-fall event and critical alert workflow.
                            </p>
                        </div>

                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="fallTestRunning
                                ? 'bg-amber-100 text-amber-800'
                                : suspectedFallCount > 0
                                    ? 'bg-red-100 text-red-700'
                                    : 'bg-green-100 text-green-700'"
                        >
                            {{ fallTestRunning
                                ? 'Testing'
                                : suspectedFallCount > 0
                                    ? 'Fall event recorded'
                                    : 'Ready' }}
                        </span>
                    </div>

                    <div class="mt-5 rounded-lg bg-gray-50 p-4">
                        <p class="text-sm font-semibold text-gray-700">
                            Simulation status
                        </p>

                        <p class="mt-2 text-lg font-bold text-gray-900">
                            {{ fallStage }}
                        </p>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ fallStatus }}
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="simulateFall"
                            :disabled="fallTestRunning || !!session.ended_at"
                            class="rounded-lg bg-red-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ fallTestRunning
                                ? 'Simulating Fall...'
                                : 'Simulate Fall' }}
                        </button>

                        <span class="text-sm text-gray-500">
                            Suspected fall events: {{ suspectedFallCount }}
                        </span>
                    </div>

                    <p class="mt-4 text-xs text-gray-500">
                        Demonstration only. This controlled simulation does not
                        represent a real fall or clinically validated detection.
                        Real sensor-based detection requires hardware calibration
                        and testing.
                    </p>

                    <p
                        v-if="session.ended_at"
                        class="mt-2 text-xs text-amber-700"
                    >
                        This session is completed. Start a new session to run another test.
                    </p>
                </div>

                <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">
                                Automatic Gait Event Detection
                            </h2>

                            <p class="mt-1 text-sm text-gray-500">
                                Events detected using a simulated walking cycle.
                            </p>
                        </div>

                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Monitoring
                        </span>
                    </div>

                    <p class="mt-4 text-sm text-gray-600">
                        {{ eventSaveStatus }}
                    </p>

                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">Heel Strikes</p>
                            <p class="mt-1 text-xl font-bold text-gray-900">
                                {{ detectedEvents.filter(e => e.type === 'heel_strike').length }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">Toe-Offs</p>
                            <p class="mt-1 text-xl font-bold text-gray-900">
                                {{ detectedEvents.filter(e => e.type === 'toe_off').length }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">Steps</p>
                            <p class="mt-1 text-xl font-bold text-gray-900">
                                {{ detectedEvents.filter(e => e.type === 'step').length }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">FOG Events</p>
                            <p class="mt-1 text-xl font-bold text-gray-900">
                                {{ detectedEvents.filter(e => e.type === 'fog').length }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-red-50 p-3">
                            <p class="text-xs text-red-600">Suspected Falls</p>
                            <p class="mt-1 text-xl font-bold text-red-700">
                                {{ suspectedFallCount }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 rounded-lg border border-gray-100 bg-gray-50 p-4">
                        <h3 class="font-semibold text-gray-800">
                            Stance Duration Analysis
                        </h3>

                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Average Stance Duration
                                </p>
                                <p class="mt-1 text-xl font-bold text-gray-900">
                                    {{ formatDuration(averageStanceDuration) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">
                                    Recorded Stance Events
                                </p>
                                <p class="mt-1 text-xl font-bold text-gray-900">
                                    {{ stanceEvents.length }}
                                </p>
                            </div>
                        </div>

                        <p class="mt-3 text-xs text-gray-500">
                            Stance duration is currently a fixed simulated value,
                            not a measurement from physical pressure sensors.
                        </p>
                    </div>

                    <div class="mt-6">
                        <h3 class="mb-3 font-semibold text-gray-800">
                            Recent Detected Events
                        </h3>

                        <div v-if="detectedEvents.length" class="space-y-2">
                            <div
                                v-for="(event, index) in detectedEvents"
                                :key="event.id ?? index"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-100 p-3"
                            >
                                <div>
                                    <p
                                        class="font-medium"
                                        :class="event.type === 'suspected_fall'
                                            ? 'text-red-700'
                                            : 'text-gray-800'"
                                    >
                                        {{ event.type.replaceAll('_', ' ').toUpperCase() }}
                                    </p>

                                    <p class="text-xs text-gray-500">
                                        {{ event.time }}
                                    </p>

                                    <p
                                        v-if="event.duration_ms !== null && event.duration_ms !== undefined"
                                        class="mt-1 text-xs font-semibold text-blue-700"
                                    >
                                        {{ event.type === 'fog'
                                            ? 'FOG episode duration'
                                            : event.type === 'toe_off'
                                                ? 'Stance duration'
                                                : 'Event duration' }}:
                                        {{ event.duration_ms }} ms
                                        ({{ (event.duration_ms / 1000).toFixed(2) }} s)
                                    </p>
                                </div>

                                <span
                                    class="text-xs font-semibold"
                                    :class="event.type === 'suspected_fall'
                                        ? 'text-red-700'
                                        : 'text-green-700'"
                                >
                                    {{ event.saved ? 'Saved to database' : 'Pending' }}
                                </span>
                            </div>
                        </div>

                        <p v-else class="text-sm text-gray-500">
                            Waiting for the first gait event...
                        </p>
                    </div>
                </div>

                <div class="rounded-xl bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-gray-900">
                            Device Battery
                        </h2>

                        <span class="font-bold text-green-700">
                            {{ readings.battery.toFixed(0) }}%
                        </span>
                    </div>

                    <div class="mt-4 h-3 overflow-hidden rounded-full bg-gray-100">
                        <div
                            class="h-full rounded-full bg-green-600 transition-all"
                            :style="{ width: readings.battery + '%' }"
                        ></div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
