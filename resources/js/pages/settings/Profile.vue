<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { send } from '@/routes/verification';

type Props = {
    mustVerifyEmail: boolean;
    status?: string;
};

defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <SettingsLayout>
        <Head title="Profile settings" />

        <section
            class="flex flex-col gap-6 rounded-3xl border border-border bg-card p-6 sm:p-8"
        >
            <Heading variant="small" title="Profile" />

            <Form
                v-bind="ProfileController.update.form()"
                class="flex flex-col gap-6"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="user.name"
                            required
                            autocomplete="name"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            :default-value="user.email"
                            required
                            autocomplete="username"
                        />
                        <InputError :message="errors.email" />
                    </div>
                </div>

                <div
                    v-if="mustVerifyEmail && !user.email_verified_at"
                    class="rounded-2xl bg-note px-4 py-3 text-sm text-note-foreground"
                >
                    Your email address isn't verified yet.
                    <Link
                        :href="send()"
                        as="button"
                        class="font-medium underline underline-offset-4"
                    >
                        Send the link again
                    </Link>
                    <p
                        v-if="status === 'verification-link-sent'"
                        class="mt-1 font-medium"
                    >
                        A new verification link is on its way.
                    </p>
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
                        data-test="update-profile-button"
                    >
                        Save
                    </Button>
                </div>
            </Form>
        </section>

        <DeleteUser />
    </SettingsLayout>
</template>
