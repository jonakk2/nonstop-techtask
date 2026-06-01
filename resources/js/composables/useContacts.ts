import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query';
import api from '@/api';
import type { Contact, ContactInput } from '@/types';

const KEY = ['contacts'];

interface Wrapped<T> {
    data: T;
}

export function useContacts() {
    const qc = useQueryClient();

    const query = useQuery({
        queryKey: KEY,
        queryFn: async (): Promise<Contact[]> => {
            const { data } = await api.get<Wrapped<Contact[]>>('/api/contacts');
            return data.data;
        },
    });

    const invalidate = () => qc.invalidateQueries({ queryKey: KEY });

    const create = useMutation({
        mutationFn: async (input: ContactInput): Promise<Contact> => {
            const { data } = await api.post<Wrapped<Contact>>('/api/contacts', input);
            return data.data;
        },
        onSuccess: invalidate,
    });

    const update = useMutation({
        mutationFn: async (payload: { id: number; input: ContactInput }): Promise<Contact> => {
            const { data } = await api.put<Wrapped<Contact>>(`/api/contacts/${payload.id}`, payload.input);
            return data.data;
        },
        onSuccess: invalidate,
    });

    const remove = useMutation({
        mutationFn: async (id: number): Promise<void> => {
            await api.delete(`/api/contacts/${id}`);
        },
        onSuccess: invalidate,
    });

    const extract = useMutation({
        mutationFn: async (id: number): Promise<Contact> => {
            const { data } = await api.post<Wrapped<Contact>>(`/api/contacts/${id}/extract`);
            return data.data;
        },
        onSuccess: invalidate,
    });

    return { query, create, update, remove, extract };
}
