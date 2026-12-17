import { usePage } from "@inertiajs/react";

export type UserType = 'owner' | 'manager' | 'tenant';

type AuthProps = { auth: { user: { type: UserType } } };

export function useUserType(): UserType {
    return usePage<AuthProps>().props.auth.user.type
}
