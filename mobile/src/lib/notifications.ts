import { http } from './api';

export type InAppNotification = {
  id: string;
  type: string;
  data: {
    type: string;
    title: string;
    body: string;
    exam_subject_id?: string;
    session_id?: string;
    attempt_id?: string;
    answer_id?: string;
    exam_id?: string;
    starts_at?: string;
    ends_at?: string;
    state?: string;
    marks?: number;
    max_marks?: number;
    feedback?: string;
    announcement_id?: string;
    audience?: string;
  };
  read_at: string | null;
  created_at: string;
};

export type NotificationListResponse = {
  data: InAppNotification[];
  meta: { unread_count: number };
};

export const notificationsApi = {
  list: async (limit = 30, unreadOnly = false): Promise<NotificationListResponse> => {
    const qs = new URLSearchParams();
    qs.set('limit', String(limit));
    if (unreadOnly) qs.set('unread', '1');
    const { data } = await http.get(`/notifications?${qs.toString()}`);
    return data;
  },
  markRead: async (id: string): Promise<void> => {
    await http.post(`/notifications/${id}/read`);
  },
  markAllRead: async (): Promise<void> => {
    await http.post('/notifications/read-all');
  },
};
