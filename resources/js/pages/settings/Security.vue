<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { disable, enable } from '@/routes/two-factor';

type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <SettingsLayout>
        <Head title="Security settings" />

        <section
            class="flex flex-col gap-6 rounded-3xl border border-border bg-card p-6 sm:p-8"
        >
            <Heading
                variant="small"
                title="Password"
                description="A long, random password keeps your recipes yours."
            />

            <Form
                v-bind="SecurityController.update.form()"
                :options="{
                    preserveScroll: true,
                }"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="flex flex-col gap-5"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="grid gap-2">
                    <Label for="current_password">Current password</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="password">New password</Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            autocomplete="new-password"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation">
                            Type it again
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                        />
                        <InputError :message="errors.password_confirmation" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <p
                        v-show="recentlySuccessful"
                        class="text-sm text-muted-foreground"
                    >
                        Saved
                    </p>
                    <Button
                        variant="ink"
                        :disabled="processing"
                        data-test="update-password-button"
                    >
                        Change password
                    </Button>
                </div>
            </Form>
        </section>

        <section
            v-if="canManageTwoFactor"
            class="flex flex-col gap-6 rounded-3xl border border-border bg-card p-6 sm:p-8"
        >
            <div class="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    variant="small"
                    title="Two-factor authentication"
                    description="A code from your authenticator app when you log in."
                />
                <span
                    class="rounded-full px-3 py-1 text-sm font-medium"
                    :class="
                        twoFactorEnabled
                            ? 'bg-secondary text-secondary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    {{ twoFactorEnabled ? 'On' : 'Off' }}
                </span>
            </div>

            <div v-if="!twoFactorEnabled">
                <Button
                    v-if="hasSetupData"
                    variant="ink"
                    @click="showSetupModal = true"
                >
                    <ShieldCheck />
                    Continue setup
                </Button>
                <Form
                    v-else
                    v-bind="enable.form()"
                    @success="showSetupModal = true"
                    #default="{ processing }"
                >
                    <Button type="submit" variant="ink" :disabled="processing">
                        <ShieldCheck />
                        Turn on
                    </Button>
                </Form>
            </div>

            <template v-else>
                <TwoFactorRecoveryCodes />

                <Form v-bind="disable.form()" #default="{ processing }">
                    <Button
                        variant="outline"
                        type="submit"
                        :disabled="processing"
                    >
                        Turn off two-factor
                    </Button>
                </Form>
            </template>

            <TwoFactorSetupModal
                v-model:isOpen="showSetupModal"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />
        </section>
    </SettingsLayout>
</template>
