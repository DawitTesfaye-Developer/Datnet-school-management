import axios from 'axios';
import * as SecureStore from 'expo-secure-store';

const API_URL = process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8000';

export const http = axios.create({
  baseURL: `${API_URL}/api/v1`,
  headers: { Accept: 'application/json' },
  timeout: 25000,
});

http.interceptors.request.use(async (config) => {
  const token = await SecureStore.getItemAsync('datnet_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

http.interceptors.response.use(
  (r) => r,
  (err) => {
    const message =
      err.response?.data?.message ??
      (err.response?.data?.errors ? Object.values(err.response.data.errors).flat()[0] : null) ??
      err.message ??
      'Network error';
    return Promise.reject(new Error(String(message)));
  },
);

export type AuthUser = {
  id: number;
  name: string;
  email: string;
  roles: string[];
  school: { id: string; name: string; currency: string } | null;
};

export async function login(email: string, password: string) {
  const { data } = await http.post('/auth/mobile-login', {
    email, password, device_name: 'DATNET Exam v2',
  });
  const { user, token } = data.data;
  await SecureStore.setItemAsync('datnet_token', token);
  await SecureStore.setItemAsync('datnet_user', JSON.stringify(user));
  return { user, token };
}

export async function logout() {
  try { await http.post('/auth/mobile-logout'); } catch {}
  await SecureStore.deleteItemAsync('datnet_token');
  await SecureStore.deleteItemAsync('datnet_user');
}

export async function getStoredUser(): Promise<AuthUser | null> {
  const raw = await SecureStore.getItemAsync('datnet_user');
  return raw ? JSON.parse(raw) : null;
}

export type ExamSessionSummary = {
  id: string;
  title: string | null;
  starts_at: string;
  ends_at: string;
  state: 'scheduled' | 'live' | 'ended' | 'cancelled';
  seconds_remaining?: number;
};

export type OnlineExam = {
  id: string; exam_name: string; exam_type: string; subject: string;
  grade_level: string; max_score: string; pass_mark: string;
  duration_minutes: number | null; question_count: number;
  attempt_status: 'not_started' | 'in_progress' | 'submitted' | 'graded';
  attempt_id: string | null; percentage: string | null;
  practice_attempts: number;
  is_bookmarked: boolean;
  session?: ExamSessionSummary | null;
};

export type ExamQuestion = {
  id: string; question_text: string;
  question_type: 'mcq' | 'true_false' | 'short_answer' | 'essay';
  marks: number; order: number;
  options: Array<{ id: string; text: string }> | null;
};

export type SavedAnswer = {
  answer_text: string | null; is_flagged: boolean;
  confidence: 'low' | 'medium' | 'high' | null;
  time_spent_seconds: number | null;
};

export type AttemptPayload = {
  attempt_id: string; mode: 'exam' | 'practice';
  started_at: string; seconds_remaining: number | null;
  violations_count: number;
  exam: { id: string; name: string; subject: string; grade_level: string;
          duration_minutes: number | null; max_score: string };
  questions: ExamQuestion[];
  saved_answers: Record<string, SavedAnswer>;
};

export type PracticeFeedback = {
  is_correct: boolean | null; correct_answer: string | null;
  explanation: string | null; marks_awarded: string | null;
};

export type AttemptResult = {
  attempt_id: string; mode: 'exam' | 'practice';
  exam: { name: string; subject: string; max_score: string };
  status: string; started_at: string; submitted_at: string;
  duration_seconds: number; total_marks: string;
  obtained_marks: string | null; percentage: string | null;
  violations_count: number;
  questions: Array<{
    question_id: string; question_text: string; question_type: string;
    your_answer: string | null; correct_answer: string | null;
    is_correct: boolean | null; marks_awarded: string | null;
    marks_total: string; time_spent_seconds: number | null;
    confidence: string | null;
  }>;
};

export const examsApi = {
  list: async (): Promise<OnlineExam[]> => {
    const { data } = await http.get('/online-exams');
    return data.data;
  },
  start: async (examSubjectId: string, mode: 'exam' | 'practice' = 'exam'): Promise<AttemptPayload> => {
    const { data } = await http.post(`/online-exams/${examSubjectId}/start`, {
      mode, device_info: 'DATNET Exam v2 / React Native',
    });
    return data.data;
  },
  saveAnswer: async (
    attemptId: string, questionId: string,
    payload: { answer_text?: string | null; is_flagged?: boolean;
               confidence?: 'low' | 'medium' | 'high' | null;
               time_spent_seconds?: number },
  ): Promise<{ seconds_remaining: number | null; feedback: PracticeFeedback | null }> => {
    const { data } = await http.post(`/exam-attempts/${attemptId}/answer`, {
      question_id: questionId, ...payload,
    });
    return data.data;
  },
  submit: async (attemptId: string): Promise<AttemptResult> => {
    const { data } = await http.post(`/exam-attempts/${attemptId}/submit`);
    return data.data;
  },
  result: async (attemptId: string): Promise<AttemptResult> => {
    const { data } = await http.get(`/exam-attempts/${attemptId}/result`);
    return data.data;
  },
  history: async () => {
    const { data } = await http.get('/exam-attempts/history');
    return data.data;
  },
  weaknesses: async (passMark = 50): Promise<WeaknessResponse> => {
    const { data } = await http.get(`/exam-stats/weaknesses?pass_mark=${passMark}`);
    return data.data;
  },
  stats: async (): Promise<ExamStats> => {
    const { data } = await http.get('/exam-stats');
    return data.data;
  },
  toggleBookmark: async (examSubjectId: string): Promise<{ bookmarked: boolean }> => {
    const { data } = await http.post(`/online-exams/${examSubjectId}/bookmark`);
    return data.data;
  },
  recordViolation: async (attemptId: string, type: string) => {
    const { data } = await http.post(`/exam-attempts/${attemptId}/violation`, { type });
    return data.data as { violations_count: number; warning: string | null };
  },
};

export type ExamStats = {
  totals: {
    attempts: number;
    passed: number;
    failed: number;
    average_percentage: number | null;
    best_percentage: number | null;
    total_time_seconds: number;
    practice_count: number;
    exam_count: number;
  };
  streak: { current: number; best: number };
  by_subject: Record<string, {
    attempts: number;
    best: number;
    average: number;
    passed: number;
  }>;
  recent: Array<{
    attempt_id: string;
    exam: string;
    subject: string;
    mode: 'exam' | 'practice';
    percentage: string | null;
    submitted_at: string;
  }>;
};

export type Weakness = {
  subject_id: string;
  subject_name: string;
  attempts: number;
  average: number;
  best: number;
  gap_to_pass: number;
  trend: number | null;
  attempts_needed: number;
  status: 'passing' | 'close' | 'struggling';
};

export type WeaknessResponse = {
  weaknesses: Weakness[];
  pass_mark: number;
};
