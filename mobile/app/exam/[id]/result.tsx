import { useEffect, useState } from 'react';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useQuery } from '@tanstack/react-query';
import {
  View, Text, ScrollView, TouchableOpacity, ActivityIndicator, StyleSheet, Dimensions,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import Animated, {
  FadeIn, FadeInUp, ZoomIn, useSharedValue, useAnimatedStyle,
  withTiming, withDelay, Easing,
} from 'react-native-reanimated';
import { examsApi } from '../../../src/lib/api';
import { ProgressRing } from '../../../src/components/ProgressRing';
import { Confetti } from '../../../src/components/Confetti';
import React from 'react';

const { width: W } = Dimensions.get('window');

export default function ResultScreen() {
  const { id, attemptId } = useLocalSearchParams<{ id: string; attemptId: string }>();
  const router = useRouter();
  const [confettiTrigger, setConfettiTrigger] = useState(false);

  const { data, isLoading, error } = useQuery({
    queryKey: ['attempt-result', attemptId],
    queryFn: () => examsApi.result(attemptId),
    enabled: !!attemptId,
  });

  const scoreValue = useSharedValue(0);

  useEffect(() => {
    if (data?.percentage) {
      scoreValue.value = withDelay(300, withTiming(Number(data.percentage), {
        duration: 1200, easing: Easing.out(Easing.cubic),
      }));
      if (Number(data.percentage) >= 50) {
        setTimeout(() => setConfettiTrigger(true), 400);
      }
    }
  }, [data]);

  if (isLoading || !data) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
        <Text style={styles.loadingText}>Loading result…</Text>
      </View>
    );
  }

  if (error) {
    return (
      <View style={styles.center}>
        <Text style={styles.errorText}>{String((error as Error).message)}</Text>
        <TouchableOpacity onPress={() => router.replace('/(app)/exams')} style={styles.backBtn}>
          <Text style={styles.backBtnText}>Back</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const pct = data.percentage ? Number(data.percentage) : null;
  const passed = pct !== null && pct >= 50;

  // Stats
  const correct = data.questions.filter((q) => q.is_correct === true).length;
  const wrong = data.questions.filter((q) => q.is_correct === false).length;
  const skipped = data.questions.filter((q) => !q.your_answer || q.your_answer.trim() === '').length;

  const avgTime = data.questions.length > 0
    ? Math.round(data.questions.reduce((sum, q) => sum + (q.time_spent_seconds ?? 0), 0) / data.questions.length)
    : 0;

  // Confidence accuracy
  const confData = data.questions.reduce(
    (acc, q) => {
      if (q.confidence === 'high') {
        acc.high.total++;
        if (q.is_correct === true) acc.high.correct++;
      } else if (q.confidence === 'medium') {
        acc.medium.total++;
        if (q.is_correct === true) acc.medium.correct++;
      } else if (q.confidence === 'low') {
        acc.low.total++;
        if (q.is_correct === true) acc.low.correct++;
      }
      return acc;
    },
    {
      high: { total: 0, correct: 0 },
      medium: { total: 0, correct: 0 },
      low: { total: 0, correct: 0 },
    },
  );

  return (
    <View style={styles.container}>
      <Confetti trigger={confettiTrigger} />

      <ScrollView>
        {/* Header */}
        <View style={styles.header}>
          <TouchableOpacity onPress={() => router.replace('/(app)/exams')} style={{ padding: 8 }}>
            <Ionicons name="close" size={24} color="#94a3b8" />
          </TouchableOpacity>
          <Text style={styles.headerTitle}>Result</Text>
          <View style={{ width: 40 }} />
        </View>

        {/* Result hero */}
        <Animated.View entering={FadeInUp.delay(200).duration(500)} style={styles.heroWrap}>
          <LinearGradient
            colors={passed ? ['#0f766e', '#115e59'] : ['#7f1d1d', '#450a0a']}
            style={styles.heroCard}
          >
            <Text style={styles.heroTitle}>{data.exam.name}</Text>
            <Text style={styles.heroSubject}>{data.exam.subject}</Text>

            {pct !== null && (
              <View style={{ alignItems: 'center', marginTop: 24 }}>
                <ProgressRing
                  size={180}
                  strokeWidth={12}
                  progress={pct / 100}
                  color={passed ? '#34d399' : '#f87171'}
                  bgColor="rgba(255,255,255,0.15)"
                >
                  <Text style={styles.scoreValue}>{pct.toFixed(1)}%</Text>
                  <Text style={styles.scoreLabel}>SCORE</Text>
                </ProgressRing>

                <View style={[styles.passPill, {
                  backgroundColor: passed ? 'rgba(16,185,129,0.3)' : 'rgba(239,68,68,0.3)',
                  marginTop: 24,
                }]}>
                  <Ionicons
                    name={passed ? 'checkmark-circle' : 'close-circle'}
                    size={16}
                    color={passed ? '#34d399' : '#f87171'}
                  />
                  <Text style={[styles.passText, { color: passed ? '#34d399' : '#f87171' }]}>
                    {passed ? 'PASSED' : 'BELOW PASS MARK'}
                  </Text>
                </View>
              </View>
            )}

            {pct === null && (
              <View style={styles.pendingBox}>
                <Ionicons name="hourglass-outline" size={40} color="#fbbf24" />
                <Text style={styles.pendingText}>Awaiting manual grading</Text>
                <Text style={styles.pendingHint}>Some answers need teacher review</Text>
              </View>
            )}
          </LinearGradient>
        </Animated.View>

        {/* Stats grid */}
        <Animated.View entering={FadeInUp.delay(400).duration(500)} style={styles.statsGrid}>
          <StatBox label="Correct" value={correct} color="#34d399" icon="checkmark-circle" />
          <StatBox label="Wrong" value={wrong} color="#f87171" icon="close-circle" />
          <StatBox label="Skipped" value={skipped} color="#fbbf24" icon="help-circle" />
          <StatBox label="Avg time" value={`${avgTime}s`} color="#60a5fa" icon="time" />
        </Animated.View>

        {/* Confidence accuracy */}
        {(confData.high.total > 0 || confData.medium.total > 0 || confData.low.total > 0) && (
          <Animated.View entering={FadeInUp.delay(600).duration(500)} style={styles.analyticsCard}>
            <Text style={styles.sectionTitle}>Confidence insight</Text>
            <Text style={styles.sectionSubtitle}>
              How accurate were you when you felt sure?
            </Text>
            {(['high', 'medium', 'low'] as const).map((level) => {
              const d = confData[level];
              if (d.total === 0) return null;
              const accuracy = d.total > 0 ? Math.round((d.correct / d.total) * 100) : 0;
              const colors = {
                high: { bg: 'rgba(16,185,129,0.15)', fg: '#34d399', emoji: '😎', label: 'Confident' },
                medium: { bg: 'rgba(251,191,36,0.15)', fg: '#fbbf24', emoji: '🤔', label: 'Maybe' },
                low: { bg: 'rgba(239,68,68,0.15)', fg: '#f87171', emoji: '😟', label: 'Not sure' },
              }[level];
              return (
                <View key={level} style={styles.confRow}>
                  <Text style={styles.confEmoji}>{colors.emoji}</Text>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.confLabel}>{colors.label}</Text>
                    <View style={styles.confBarBg}>
                      <View style={[styles.confBarFill, {
                        width: `${accuracy}%`, backgroundColor: colors.fg,
                      }]} />
                    </View>
                  </View>
                  <Text style={[styles.confPct, { color: colors.fg }]}>{accuracy}%</Text>
                </View>
              );
            })}
          </Animated.View>
        )}

        {/* Answer review */}
        <View style={{ padding: 16, paddingTop: 0 }}>
          <Text style={styles.sectionTitle}>Answer review</Text>
          {data.questions.map((q, idx) => {
            const correct = q.is_correct === true;
            const wrong_ = q.is_correct === false;
            const pending = q.is_correct === null;
            const borderColor = correct ? 'rgba(16,185,129,0.3)' : wrong_ ? 'rgba(239,68,68,0.3)' : 'rgba(251,191,36,0.3)';
            const bgColor = correct ? 'rgba(16,185,129,0.05)' : wrong_ ? 'rgba(239,68,68,0.05)' : 'rgba(251,191,36,0.05)';

            return (
              <Animated.View
                key={q.question_id}
                entering={FadeInUp.delay(800 + idx * 40).duration(300)}
                style={[styles.answerCard, { borderColor, backgroundColor: bgColor }]}
              >
                <View style={styles.answerHeader}>
                  <Text style={styles.answerNum}>Q{idx + 1}</Text>
                  <View style={{ flexDirection: 'row', gap: 8, alignItems: 'center' }}>
                    {q.time_spent_seconds !== null && q.time_spent_seconds > 0 && (
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 3 }}>
                        <Ionicons name="time-outline" size={11} color="#64748b" />
                        <Text style={styles.answerMetaText}>{q.time_spent_seconds}s</Text>
                      </View>
                    )}
                    {q.confidence && (
                      <View style={styles.confMiniBadge}>
                        <Text style={styles.confMiniEmoji}>
                          {q.confidence === 'high' ? '😎' : q.confidence === 'medium' ? '🤔' : '😟'}
                        </Text>
                      </View>
                    )}
                    {correct && <Ionicons name="checkmark-circle" size={20} color="#34d399" />}
                    {wrong_ && <Ionicons name="close-circle" size={20} color="#f87171" />}
                    {pending && <Ionicons name="time-outline" size={20} color="#fbbf24" />}
                  </View>
                </View>

                <Text style={styles.answerQuestion}>{q.question_text}</Text>

                <View style={styles.answerDetail}>
                  <Text style={styles.answerLabel}>Your answer</Text>
                  <Text style={[
                    styles.answerValue,
                    correct && { color: '#34d399' },
                    wrong_ && { color: '#f87171' },
                  ]}>
                    {q.your_answer || <Text style={{ fontStyle: 'italic', color: '#64748b' }}>Not answered</Text>}
                  </Text>
                </View>

                {wrong_ && q.correct_answer && (
                  <View style={styles.answerDetail}>
                    <Text style={styles.answerLabel}>Correct answer</Text>
                    <Text style={[styles.answerValue, { color: '#34d399' }]}>{q.correct_answer}</Text>
                  </View>
                )}
              </Animated.View>
            );
          })}
        </View>
      </ScrollView>
    </View>
  );
}

function StatBox({ label, value, color, icon }: {
  label: string; value: string | number; color: string; icon: any;
}) {
  return (
    <View style={styles.statBox}>
      <Ionicons name={icon} size={18} color={color} style={{ marginBottom: 4 }} />
      <Text style={[styles.statValue, { color }]}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a', padding: 20 },
  loadingText: { color: '#94a3b8', marginTop: 12 },
  errorText: { color: '#fca5a5', fontSize: 15, marginBottom: 20 },
  backBtn: { paddingHorizontal: 20, paddingVertical: 10, backgroundColor: 'rgba(20,184,166,0.2)', borderRadius: 8 },
  backBtnText: { color: '#5eead4', fontWeight: '600' },

  header: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 12, paddingVertical: 12,
  },
  headerTitle: { fontSize: 16, fontWeight: '600', color: '#ffffff' },

  heroWrap: { paddingHorizontal: 16 },
  heroCard: {
    borderRadius: 24, padding: 24, alignItems: 'center',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.15)',
  },
  heroTitle: { fontSize: 22, fontWeight: '700', color: '#ffffff', textAlign: 'center' },
  heroSubject: { fontSize: 14, color: '#a7f3d0', marginTop: 4 },
  scoreValue: { fontSize: 42, fontWeight: '800', color: '#ffffff', letterSpacing: -1 },
  scoreLabel: { fontSize: 11, color: '#cbd5e1', fontWeight: '700', letterSpacing: 2, marginTop: 2 },
  passPill: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    paddingHorizontal: 16, paddingVertical: 8, borderRadius: 20,
  },
  passText: { fontSize: 13, fontWeight: '700', letterSpacing: 1 },
  pendingBox: { alignItems: 'center', padding: 24 },
  pendingText: { fontSize: 16, fontWeight: '600', color: '#fbbf24', marginTop: 12 },
  pendingHint: { fontSize: 13, color: '#94a3b8', marginTop: 4 },

  statsGrid: {
    flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginTop: 16, marginBottom: 16,
  },
  statBox: {
    flex: 1, alignItems: 'center', padding: 12,
    backgroundColor: 'rgba(255,255,255,0.04)',
    borderRadius: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)',
  },
  statValue: { fontSize: 20, fontWeight: '700' },
  statLabel: { fontSize: 10, color: '#94a3b8', marginTop: 2, textTransform: 'uppercase', letterSpacing: 0.5 },

  analyticsCard: {
    marginHorizontal: 16, marginBottom: 16, padding: 16,
    backgroundColor: 'rgba(15,23,42,0.7)', borderRadius: 16,
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)',
  },
  sectionTitle: {
    fontSize: 12, fontWeight: '700', color: '#5eead4',
    letterSpacing: 1.5, textTransform: 'uppercase', marginBottom: 4,
  },
  sectionSubtitle: { fontSize: 12, color: '#94a3b8', marginBottom: 12 },

  confRow: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 10 },
  confEmoji: { fontSize: 20 },
  confLabel: { fontSize: 12, color: '#cbd5e1', fontWeight: '500' },
  confBarBg: {
    height: 6, backgroundColor: 'rgba(255,255,255,0.08)',
    borderRadius: 3, marginTop: 4, overflow: 'hidden',
  },
  confBarFill: { height: 6, borderRadius: 3 },
  confPct: { fontSize: 13, fontWeight: '700' },

  answerCard: {
    borderRadius: 12, padding: 16, marginBottom: 10,
    borderWidth: 1,
  },
  answerHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  answerNum: { fontSize: 11, fontWeight: '700', color: '#94a3b8', letterSpacing: 1 },
  answerMetaText: { fontSize: 11, color: '#64748b' },
  confMiniBadge: {
    width: 22, height: 22, borderRadius: 11,
    backgroundColor: 'rgba(255,255,255,0.06)',
    alignItems: 'center', justifyContent: 'center',
  },
  confMiniEmoji: { fontSize: 12 },
  answerQuestion: { fontSize: 14, color: '#e2e8f0', fontWeight: '500', marginBottom: 12 },
  answerDetail: { marginTop: 6 },
  answerLabel: { fontSize: 10, color: '#64748b', textTransform: 'uppercase', letterSpacing: 1 },
  answerValue: { fontSize: 14, color: '#cbd5e1', marginTop: 2 },
});
