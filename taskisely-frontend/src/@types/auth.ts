import DateTimepicker from "@/components/ui/DatePicker/DateTimepicker";

export type SignInCredential = {
    username: string
    password: string
}

export type SignInResponse = {
    token: string
    data: {
        userId: string,
        roles: string[]
        username: string,
        email: string,
        firstName: string,
        lastName: string,
        createdAt: Date
    }
}

export type SignUpResponse = SignInResponse

export type SignUpCredential = {
    userName: string
    email: string
    password: string
}

export type ForgotPassword = {
    email: string
}

export type ResetPassword = {
    password: string
}

export type AuthRequestStatus = 'success' | 'failed' | ''

export type AuthResult = Promise<{
    status: AuthRequestStatus
    message: string
}>

export type User = {
    userId?: string | null,
    roles?: string[] | null,
    username?: string | null,
    email?: string | null,
    firstName?: string | null,
    lastName?: string | null,
    createdAt?: Date | null
}

export type Token = {
    accessToken: string
    refereshToken?: string
}

export type OauthSignInCallbackPayload = {
    onSignIn: (tokens: Token, user?: User) => void
    redirect: () => void
}
