import { useQuery } from '@tanstack/react-query';
import {
  View, Text, ScrollView, ActivityIndicator, StyleSheet, TouchableOpacity,
} from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import Animated, { FadeInUp } from 'react-native-reanimated';
import { http } from '../../src/lib/api';
import type { WeaknessResponse } from '../../src/lib/api';
import React from 'react';
import { WeaknessPanel } from '../../src/components/WeaknessPanel';

interface ExamStatsData {
  totals: {
    attempts: number;
    passed: number;
    failed: number;
    exam_count: number;
    practice_count: number;
    average_percentage: number | string | null;
    best_percentage: number | string | null;
    total_time_seconds: number;
  };
  streak: {
    current: number;
    best: number;
  };
  by_subject: Record<string, {
    average: number;
    attempts: number;
    best: number;
  }>;
  recent: Array<{
    attempt_id: number;
    exam: string;
    subject: string;
    submitted_at: string;
    mode: 'exam' | 'practice';
    percentage: number | string | null;
  }>;
}

function fmtTime(sec: number): string {
  if (sec < 60) return `${sec}s`;
  const m = Math.floor(sec / 60);
  if (m < 60) return `${m}m`;
  const h = Math.floor(m / 60);
  const rm = m % 60;
  return `${h}h ${rm}m`;
}

export default function StatsScreen() {
  const router = useRouter();
  const { data, isLoading, error } = useQuery<ExamStatsData>({
    queryKey: ['exam-stats'],
    queryFn: async () => {
      const { data } = await http.get('/exam-stats');
      return data.data as ExamStatsData;
    },
  });

  const { data: weaknessData } = useQuery<WeaknessResponse>({
    queryKey: ['exam-weaknesses'],
    queryFn: async () => {
      const { data } = await http.get('/exam-stats/weaknesses?pass_mark=50');
      return data.data as WeaknessResponse;
    },
  });

  if (isLoading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
      </View>
    );
  }

  if (error || !data) {
    return (
      <View style={styles.center}>
        <Ionicons name="alert-circle-outline" size={48} color="#fca5a5" />
        <Text style={styles.errorText}>{String((error as Error)?.message ?? 'Could not load stats')}</Text>
      </View>
    );
  }

  const { totals, streak, by_subject, recent } = data;
  const passRate = totals.attempts > 0 ? Math.round((totals.passed / totals.attempts) * 100) : 0;

  return (
    <ScrollView style={styles.container} contentContainerStyle={{ paddingBottom: 40 }}>
      <View style={styles.header}>
        <Text style={styles.title}>Your progress</Text>
        <Text style={styles.subtitle}>Personal exam analytics</Text>
      </View>

      {totals.attempts === 0 ? (
        <View style={styles.empty}>
          <Ionicons name="stats-chart-outline" size={56} color="#475569" />
          <Text style={styles.emptyText}>No data yet</Text>
          <Text style={styles.emptyHint}>
            Take your first exam to see your progress here
          </Text>
        </View>
      ) : (
        <>
          {/* Streak banner */}
          <Animated.View entering={FadeInUp.duration(400)}>
            <LinearGradient
              colors={['#0f766e', '#115e59']}
              style={styles.streakCard}
            >
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <View style={styles.fireBadge}>
                  <Text style={{ fontSize: 28 }}>🔥</Text>
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.streakLabel}>CURRENT STREAK</Text>
                  <Text style={styles.streakValue}>
                    {streak.current} day{streak.current !== 1 ? 's' : ''}
                  </Text>
                </View>
                <View style={{ alignItems: 'flex-end' }}>
                  <Text style={styles.streakLabel}>BEST</Text>
                  <Text style={styles.streakBest}>{streak.best}</Text>
                </View>
              </View>
            </LinearGradient>
          </Animated.View>

          {/* Overview cards */}
          <Animated.View entering={FadeInUp.delay(100).duration(400)} style={styles.overviewGrid}>
            <BigStat
              label="Attempts"
              value={totals.attempts}
              sub={`${totals.exam_count} exam · ${totals.practice_count} practice`}
              icon="document-text"
              color="#60a5fa"
            />
            <BigStat
              label="Average"
              value={totals.average_percentage ? `${Number(totals.average_percentage).toFixed(1)}%` : '—'}
              sub={totals.best_percentage ? `Best: ${Number(totals.best_percentage).toFixed(0)}%` : ''}
              icon="trending-up"
              color="#5eead4"
            />
            <BigStat
              label="Pass rate"
              value={`${passRate}%`}
              sub={`${totals.passed} passed · ${totals.failed} failed`}
              icon="checkmark-circle"
              color={passRate >= 70 ? '#34d399' : passRate >= 50 ? '#fbbf24' : '#f87171'}
            />
            <BigStat
              label="Time spent"
              value={fmtTime(totals.total_time_seconds)}
              sub="across all attempts"
              icon="time"
              color="#a78bfa"
            />
          </Animated.View>

          {/* Per-subject breakdown */}
          {Object.keys(by_subject).length > 0 && (
            <Animated.View entering={FadeInUp.delay(200).duration(400)}>
              <Text style={styles.sectionTitle}>By subject</Text>
              <View style={styles.section}>
                {Object.entries(by_subject).map(([subject, data]) => {
                  const avg = data.average;
                  const avgColor = avg >= 75 ? '#34d399' : avg >= 50 ? '#fbbf24' : '#f87171';
                  return (
                    <View key={subject} style={styles.subjectRow}>
                      <View style={{ flex: 1 }}>
                        <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 6 }}>
                          <Text style={styles.subjectName}>{subject}</Text>
                          <Text style={[styles.subjectAvg, { color: avgColor }]}>
                            {avg.toFixed(1)}%
                          </Text>
                        </View>
                        <View style={styles.subjectBarBg}>
                          <View style={[styles.subjectBarFill, {
                            width: `${Math.min(100, avg)}%`,
                            backgroundColor: avgColor,
                          }]} />
                        </View>
                        <Text style={styles.subjectMeta}>
                          {data.attempts} attempt{data.attempts !== 1 ? 's' : ''} · best {data.best.toFixed(0)}%
                        </Text>
                      </View>
                    </View>
                  );
                })}
              </View>
            </Animated.View>
          )}

          {/* Weaknesses */}
          {weaknessData && (
            <Animated.View entering={FadeInUp.delay(250).duration(400)}>
              <Text style={styles.sectionTitle}>Areas to improve</Text>
              <View style={styles.section}>
                <WeaknessPanel weaknesses={weaknessData.weaknesses} />
              </View>
            </Animated.View>
          )}

          {/* Recent activity */}
          {recent.length > 0 && (
            <Animated.View entering={FadeInUp.delay(300).duration(400)}>
              <Text style={styles.sectionTitle}>Recent activity</Text>
              <View style={styles.section}>
                {recent.map((r) => {
                  const pct = r.percentage ? Number(r.percentage) : null;
                  const passed = pct !== null && pct >= 50;
                  return (
                    <TouchableOpacity
                      key={r.attempt_id}
                      onPress={() => router.push(`/exam/${r.attempt_id}/result?attemptId=${r.attempt_id}`)}
                      style={styles.recentRow}
                    >
                      <View style={[styles.recentBadge, {
                        backgroundColor: passed ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)',
                      }]}>
                        <Ionicons
                          name={r.mode === 'practice' ? 'refresh' : 'document-text'}
                          size={16}
                          color={passed ? '#34d399' : '#f87171'}
                        />
                      </View>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.recentTitle} numberOfLines={1}>{r.exam}</Text>
                        <Text style={styles.recentMeta} numberOfLines={1}>
                          {r.subject} · {new Date(r.submitted_at).toLocaleDateString()}
                          {r.mode === 'practice' && ' · practice'}
                        </Text>
                      </View>
                      {pct !== null && (
                        <Text style={[styles.recentScore, { color: passed ? '#34d399' : '#f87171' }]}>
                          {pct.toFixed(0)}%
                        </Text>
                      )}
                    </TouchableOpacity>
                  );
                })}
              </View>
            </Animated.View>
          )}
        </>
      )}
    </ScrollView>
  );
}

function BigStat({ label, value, sub, icon, color }: {
  label: string; value: string | number; sub?: string; icon: any; color: string;
}) {
  return (
    <View style={styles.bigStat}>
      <View style={[styles.bigStatIcon, { backgroundColor: `${color}22` }]}>
        <Ionicons name={icon} size={18} color={color} />
      </View>
      <Text style={[styles.bigStatValue, { color }]}>{value}</Text>
      <Text style={styles.bigStatLabel}>{label}</Text>
      {sub && <Text style={styles.bigStatSub}>{sub}</Text>}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a' },
  errorText: { color: '#fca5a5', fontSize: 15, marginTop: 12 },
  header: { padding: 20, paddingBottom: 8 },
  title: { fontSize: 30, fontWeight: '700', color: '#ffffff', letterSpacing: -0.7 },
  subtitle: { fontSize: 13, color: '#5eead4', marginTop: 4, fontWeight: '500' },

  streakCard: {
    marginHorizontal: 16, marginTop: 16, padding: 20, borderRadius: 20,
    borderWidth: 1, borderColor: 'rgba(45,212,191,0.3)',
  },
  fireBadge: {
    width: 56, height: 56, borderRadius: 28,
    backgroundColor: 'rgba(251,191,36,0.2)',
    alignItems: 'center', justifyContent: 'center',
  },
  streakLabel: { fontSize: 10, fontWeight: '700', color: '#a7f3d0', letterSpacing: 1.5 },
  streakValue: { fontSize: 24, fontWeight: '700', color: '#ffffff', marginTop: 2 },
  streakBest: { fontSize: 22, fontWeight: '700', color: '#fbbf24', marginTop: 2 },

  overviewGrid: {
    flexDirection: 'row', flexWrap: 'wrap', gap: 8,
    paddingHorizontal: 16, marginTop: 16,
  },
  bigStat: {
    width: '48%', padding: 16, borderRadius: 16,
    backgroundColor: 'rgba(15,23,42,0.7)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)',
  },
  bigStatIcon: {
    width: 36, height: 36, borderRadius: 10,
    alignItems: 'center', justifyContent: 'center',
    marginBottom: 10,
  },
  bigStatValue: { fontSize: 22, fontWeight: '700' },
  bigStatLabel: { fontSize: 12, color: '#cbd5e1', marginTop: 2, fontWeight: '500' },
  bigStatSub: { fontSize: 10, color: '#64748b', marginTop: 4 },

  sectionTitle: {
    fontSize: 12, fontWeight: '700', color: '#5eead4',
    letterSpacing: 1.5, textTransform: 'uppercase',
    marginTop: 24, marginBottom: 10, marginLeft: 20,
  },
  section: {
    marginHorizontal: 16, padding: 16, borderRadius: 16,
    backgroundColor: 'rgba(15,23,42,0.7)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)',
  },

  subjectRow: { marginBottom: 16 },
  subjectName: { fontSize: 14, fontWeight: '600', color: '#ffffff' },
  subjectAvg: { fontSize: 15, fontWeight: '700' },
  subjectBarBg: {
    height: 8, backgroundColor: 'rgba(255,255,255,0.08)',
    borderRadius: 4, overflow: 'hidden',
  },
  subjectBarFill: { height: 8, borderRadius: 4 },
  subjectMeta: { fontSize: 11, color: '#64748b', marginTop: 6 },

  recentRow: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    paddingVertical: 10,
    borderBottomWidth: 1, borderBottomColor: 'rgba(255,255,255,0.05)',
  },
  recentBadge: {
    width: 36, height: 36, borderRadius: 10,
    alignItems: 'center', justifyContent: 'center',
  },
  recentTitle: { fontSize: 13, fontWeight: '600', color: '#ffffff' },
  recentMeta: { fontSize: 11, color: '#94a3b8', marginTop: 2 },
  recentScore: { fontSize: 16, fontWeight: '700' },

  empty: { alignItems: 'center', padding: 60 },
  emptyText: { fontSize: 16, fontWeight: '600', color: '#ffffff', marginTop: 16 },
  emptyHint: { fontSize: 13, color: '#64748b', marginTop: 6, textAlign: 'center' },
});
