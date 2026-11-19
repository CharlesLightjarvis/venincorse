export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    timezone: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    can?: {
        reserveTrial: boolean;
        viewOwnTrials: boolean;
        viewAllTrials: boolean;
        updateTrials: boolean;
        manageAvailability: boolean;
        manageCourses: boolean;
        enrollInCourses: boolean;
        viewOwnCourses: boolean;
        manageExams: boolean;
        enrollInExams: boolean;
        viewOwnExams: boolean;
        manageWorkshops: boolean;
        enrollInWorkshops: boolean;
        viewOwnWorkshops: boolean;
    };
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
