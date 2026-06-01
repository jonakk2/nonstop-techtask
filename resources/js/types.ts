export interface User {
    id: number;
    name: string;
    email: string;
}

export interface ContactProfile {
    techSkills: string[];
    yearsOfExperience: number | null;
    seniority: 'junior' | 'medior' | 'senior' | null;
    locationPreference: string | null;
}

export interface Contact {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    description: string | null;
    profile: ContactProfile | null;
    created_at: string;
    updated_at: string;
}

export interface ContactInput {
    name: string;
    email: string | null;
    phone: string | null;
    description: string | null;
}
