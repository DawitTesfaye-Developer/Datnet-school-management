import { useEffect, useRef, useState, useCallback } from 'react';
import {
  View, Text, TouchableOpacity, ScrollView, TextInput, StyleSheet,
  ActivityIndicator, Alert, BackHandler, AppState, type AppStateStatus,
} from 'react-native';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import Animated, {
  FadeIn, FadeInRight, FadeInLeft,
  useSharedValue, useAnimatedStyle, withSequence, withTiming, withRepeat,
} from 'react-native-reanimated';
import { examsApi, type AttemptPayload, type PracticeFeedback } from '../../src/lib/api';
import { haptics } from '../../src/lib/haptics';
import { Calculator } from '../../src/components/Calculator';
import { ScratchPad } from '../../src/components/ScratchPad';
import { ReviewModal } from '../../src/components/ReviewModal';
import { ProgressRing } from '../../src/components/ProgressRing';
import React from 'react';

type Confidence = 'low' | 'medium' | 'high';

export default function TakeExamScreen() {
  const { id, mode: modeParam } = useLocalSearchParams<{ id: string; mode?: string }>();
  const router = useRouter();
  const mode: 'exam' | 'practice' = modeParam === 'practice' ? 'practice' : 'exam';

  const [attempt, setAttempt] = useState<AttemptPayload | null>(null);
  const [answers, setAnswers] = useState<Record<string, string>>({});
  const [flags, setFlags] = useState<Record<string, boolean>>({});
  const [confidence, setConfidence] = useState<Record<string, Confidence | null>>({});
  const [timeSpent, setTimeSpent] = useState<Record<string, number>>({});
  const [feedback, setFeedback] = useState<Record<string, PracticeFeedback>>({});

  const [currentIndex, setCurrentIndex] = useState(0);
  const [secondsRemaining, setSecondsRemaining] = useState<number | null>(null);
  const [starting, setStarting] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [saveStatus, setSaveStatus] = useState<'idle' | 'saving' | 'saved'>('idle');

  const [showCalculator, setShowCalculator] = useState(false);
  const [showScratchPad, setShowScratchPad] = useState(false);
  const [showReview, setShowReview] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [violations, setViolations] = useState(0);
  const [slideDir, setSlideDir] = useState<'right' | 'left'>('right');

  const questionStartedAt = useRef<number>(Date.now());
  const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const saveTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const appStateRef = useRef<AppStateStatus | null | undefined>(AppState.currentState as AppStateStatus | null | undefined);
  const autoSubmittedRef = useRef(false);
  const timerPulse = useSharedValue(1);

  // Pulse timer when < 5 min remaining
  useEffect(() => {
    if (secondsRemaining !== null && secondsRemaining < 300 && secondsRemaining > 0) {
      timerPulse.value = withRepeat(
        withSequence(
          withTiming(1.08, { duration: 500 }),
          withTiming(1, { duration: 500 }),
        ),
        -1,
        true,
      );
    } else {
      timerPulse.value = 1;
    }
  }, [secondsRemaining]);

  const timerAnimStyle = useAnimatedStyle(() => ({
    transform: [{ scale: timerPulse.value }],
  }));

  // Start / resume attempt
  useEffect(() => {
    (async () => {
      try {
        const data = await examsApi.start(id, mode);
        setAttempt(data);
        setSecondsRemaining(data.seconds_remaining);
        setViolations(data.violations_count);

        const ia: Record<string, string> = {};
        const if_: Record<string, boolean> = {};
        const ic: Record<string, Confidence | null> = {};
        const it: Record<string, number> = {};
        for (const [qid, saved] of Object.entries(data.saved_answers ?? {})) {
          if (saved.answer_text) ia[qid] = saved.answer_text;
          if (saved.is_flagged) if_[qid] = true;
          if (saved.confidence) ic[qid] = saved.confidence as Confidence;
          if (saved.time_spent_seconds) it[qid] = saved.time_spent_seconds;
        }
        setAnswers(ia); setFlags(if_); setConfidence(ic); setTimeSpent(it);
      } catch (e: unknown) {
        const msg = e instanceof Error ? e.message : 'Could not start exam';
        // Session-related errors get friendlier framing
        if (msg.toLowerCase().includes('session') || msg.toLowerCase().includes('opens at') || msg.toLowerCase().includes('has ended')) {
          setError('This exam is not open right now.\n\n' + msg);
        } else {
          setError(msg);
        }
      } finally {
        setStarting(false);
        questionStartedAt.current = Date.now();
      }
    })();
  }, [id, mode]);

  // Timer countdown
  useEffect(() => {
    if (!attempt || secondsRemaining === null) return;
    if (secondsRemaining <= 0) {
      if (!autoSubmittedRef.current) {
        autoSubmittedRef.current = true;
        haptics.error();
        Alert.alert('Time up', 'Your exam is being submitted automatically.');
        doSubmit();
      }
      return;
    }
    timerRef.current = setTimeout(() => setSecondsRemaining((s) => (s === null ? null : s - 1)), 1000);
    return () => { if (timerRef.current) clearTimeout(timerRef.current); };
  }, [secondsRemaining, attempt]);

  // Anti-cheat
  useEffect(() => {
    if (!attempt || attempt.mode !== 'exam') return;
    const sub = AppState.addEventListener('change', (next) => {
      const prev = appStateRef.current;
      appStateRef.current = next;
      if (prev === 'active' && (next === 'background' || next === 'inactive')) {
        recordViolation('app_backgrounded');
      }
    });
    return () => sub.remove();
  }, [attempt]);

  const recordViolation = useCallback(async (type: string) => {
    if (!attempt) return;
    try {
      const res = await examsApi.recordViolation(attempt.attempt_id, type);
      setViolations(res.violations_count);
      if (res.warning) {
        haptics.warning();
        Alert.alert('⚠️ Warning', res.warning);
      }
    } catch {}
  }, [attempt]);

  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      if (submitting) return true;
      Alert.alert('Exit exam?', 'Your progress is saved. You can resume later.', [
        { text: 'Stay', style: 'cancel' },
        { text: 'Exit', onPress: () => { haptics.light(); router.replace('/(app)/exams'); } },
      ]);
      return true;
    });
    return () => sub.remove();
  }, [submitting]);

  const persistCurrentQuestion = useCallback(
    (questionId: string, updates: {
      answer_text?: string | null;
      is_flagged?: boolean;
      confidence?: Confidence | null;
    }) => {
      if (!attempt) return;
      if (saveTimerRef.current) clearTimeout(saveTimerRef.current);
      saveTimerRef.current = setTimeout(async () => {
        try {
          setSaveStatus('saving');
          const elapsed = Math.floor((Date.now() - questionStartedAt.current) / 1000);
          const payload = {
            answer_text: updates.answer_text !== undefined ? updates.answer_text : (answers[questionId] ?? null),
            is_flagged: updates.is_flagged !== undefined ? updates.is_flagged : !!flags[questionId],
            confidence: updates.confidence !== undefined ? updates.confidence : confidence[questionId] ?? null,
            time_spent_seconds: (timeSpent[questionId] ?? 0) + elapsed,
          };
          const res = await examsApi.saveAnswer(attempt.attempt_id, questionId, payload);
          setSaveStatus('saved');
          setTimeout(() => setSaveStatus('idle'), 1200);
          if (res.feedback) {
            setFeedback((prev) => ({ ...prev, [questionId]: res.feedback! }));
          }
        } catch {
          setSaveStatus('idle');
        }
      }, 350);
    },
    [attempt, answers, flags, confidence, timeSpent],
  );

  const goTo = (index: number) => {
    if (!attempt) return;
    setSlideDir(index > currentIndex ? 'right' : 'left');
    const fromQ = attempt.questions[currentIndex];
    const toQ = attempt.questions[index];
    const elapsed = Math.floor((Date.now() - questionStartedAt.current) / 1000);
    setTimeSpent({ ...timeSpent, [fromQ.id]: (timeSpent[fromQ.id] ?? 0) + elapsed });
    persistCurrentQuestion(fromQ.id, {});
    haptics.light();
    setCurrentIndex(index);
    questionStartedAt.current = Date.now();
    if (toQ) persistCurrentQuestion(toQ.id, {});
  };

  const setAnswer = (value: string) => {
    if (!attempt) return;
    const q = attempt.questions[currentIndex];
    setAnswers({ ...answers, [q.id]: value });
    persistCurrentQuestion(q.id, { answer_text: value });
  };

  const toggleFlag = () => {
    if (!attempt) return;
    const q = attempt.questions[currentIndex];
    const next = !flags[q.id];
    haptics.selection();
    setFlags({ ...flags, [q.id]: next });
    persistCurrentQuestion(q.id, { is_flagged: next });
  };

  const setConfidenceLevel = (level: Confidence) => {
    if (!attempt) return;
    const q = attempt.questions[currentIndex];
    haptics.selection();
    const next = confidence[q.id] === level ? null : level;
    setConfidence({ ...confidence, [q.id]: next });
    persistCurrentQuestion(q.id, { confidence: next });
  };

  const doSubmit = async () => {
    if (!attempt || submitting) return;
    setSubmitting(true);
    try {
      await examsApi.submit(attempt.attempt_id);
      haptics.success();
      router.replace(`/exam/${id}/result?attemptId=${attempt.attempt_id}`);
    } catch (e: unknown) {
      haptics.error();
      Alert.alert('Submit failed', e instanceof Error ? e.message : 'Please try again');
      setSubmitting(false);
    }
  };

  const confirmSubmit = () => {
    Alert.alert(
      'Submit exam?',
      'You cannot change answers after submitting.',
      [
        { text: 'Cancel', style: 'cancel' },
        { text: 'Submit', style: 'destructive', onPress: doSubmit },
      ],
    );
  };

  if (starting) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
        <Text style={styles.loadingText}>Preparing your exam…</Text>
      </View>
    );
  }

  if (error || !attempt) {
    return (
      <View style={styles.center}>
        <Ionicons name="alert-circle-outline" size={48} color="#fca5a5" />
        <Text style={styles.errorText}>{error ?? 'Could not load exam'}</Text>
        <TouchableOpacity onPress={() => router.replace('/(app)/exams')} style={styles.backBtn}>
          <Text style={styles.backBtnText}>Back to exams</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const q = attempt.questions[currentIndex];
  const answered = Object.values(answers).filter((v) => v && v.trim()).length;
  const total = attempt.questions.length;
  const progress = total > 0 ? (currentIndex + 1) / total : 0;
  const isFlagged = flags[q.id];
  const currentConfidence = confidence[q.id] ?? null;
  const currentFeedback = feedback[q.id];
  const urgent = secondsRemaining !== null && secondsRemaining < 300;

  return (
    <View style={styles.container}>
      {/* Top bar with progress ring */}
      <View style={styles.topBar}>
        <TouchableOpacity
          onPress={() => {
            Alert.alert('Exit exam?', 'Your progress is saved. You can resume later.', [
              { text: 'Stay', style: 'cancel' },
              { text: 'Exit', onPress: () => { haptics.light(); router.replace('/(app)/exams'); } },
            ]);
          }}
        >
          <Ionicons name="close" size={24} color="#94a3b8" />
        </TouchableOpacity>

        <View style={styles.topCenter}>
          <Text style={styles.examTitle} numberOfLines={1}>
            {attempt.exam.subject}
            {mode === 'practice' && <Text style={styles.practiceTag}> · PRACTICE</Text>}
          </Text>
          <Text style={styles.progressText}>
            {answered} of {total} answered
          </Text>
        </View>

        <ProgressRing
          size={48} strokeWidth={4}
          progress={progress}
          color={urgent ? '#f87171' : '#14b8a6'}
        >
          <Text style={styles.ringText}>{currentIndex + 1}/{total}</Text>
        </ProgressRing>
      </View>

      {/* Timer strip */}
      {secondsRemaining !== null && (
        <Animated.View style={[styles.timerStrip, urgent && styles.timerStripUrgent, timerAnimStyle]}>
          <Ionicons name="time" size={14} color={urgent ? '#fca5a5' : '#5eead4'} />
          <Text style={[styles.timerText, urgent && { color: '#fca5a5' }]}>
            {String(Math.floor(secondsRemaining / 60)).padStart(2, '0')}:
            {String(secondsRemaining % 60).padStart(2, '0')}
            {urgent && ' · HURRY'}
          </Text>
        </Animated.View>
      )}

      {/* Question */}
      <ScrollView
        key={currentIndex}
        style={{ flex: 1 }}
        contentContainerStyle={styles.questionWrap}
        keyboardShouldPersistTaps="handled"
      >
        <Animated.View entering={slideDir === 'right' ? FadeInRight.duration(250) : FadeInLeft.duration(250)}>
          <View style={styles.qHead}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
              <Text style={styles.qNumber}>QUESTION {currentIndex + 1}</Text>
              {isFlagged && (
                <View style={styles.flagBadge}>
                  <Ionicons name="flag" size={11} color="#60a5fa" />
                  <Text style={styles.flagBadgeText}>FLAGGED</Text>
                </View>
              )}
            </View>
            <View style={{ flexDirection: 'row', gap: 8, alignItems: 'center' }}>
              {saveStatus === 'saving' && <Text style={styles.saveStatus}>Saving…</Text>}
              {saveStatus === 'saved' && (
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                  <Ionicons name="checkmark-circle" size={14} color="#5eead4" />
                  <Text style={[styles.saveStatus, { color: '#5eead4' }]}>Saved</Text>
                </View>
              )}
              <View style={styles.qMarks}>
                <Text style={styles.qMarksText}>{q.marks} mark{q.marks > 1 ? 's' : ''}</Text>
              </View>
            </View>
          </View>

          <Text style={styles.questionText}>{q.question_text}</Text>

          {/* Answer inputs */}
          {q.question_type === 'mcq' && q.options && (
            <View style={{ marginTop: 20, gap: 10 }}>
              {q.options.map((opt, i) => {
                const selected = answers[q.id] === opt.id;
                const letter = String.fromCharCode(65 + i);
                return (
                  <TouchableOpacity
                    key={opt.id}
                    onPress={() => { haptics.light(); setAnswer(opt.id); }}
                    style={[styles.option, selected && styles.optionSelected]}
                    activeOpacity={0.7}
                  >
                    <View style={[styles.optionLetter, selected && styles.optionLetterSelected]}>
                      <Text style={[styles.optionLetterText, selected && { color: '#fff' }]}>
                        {letter}
                      </Text>
                    </View>
                    <Text style={[styles.optionText, selected && styles.optionTextSelected]}>
                      {opt.text}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          )}

          {q.question_type === 'true_false' && (
            <View style={{ marginTop: 20, gap: 10 }}>
              {['true', 'false'].map((v) => {
                const selected = answers[q.id] === v;
                return (
                  <TouchableOpacity
                    key={v}
                    onPress={() => { haptics.light(); setAnswer(v); }}
                    style={[styles.option, selected && styles.optionSelected]}
                    activeOpacity={0.7}
                  >
                    <View style={[styles.optionLetter, selected && styles.optionLetterSelected]}>
                      <Ionicons
                        name={v === 'true' ? 'checkmark' : 'close'}
                        size={16}
                        color={selected ? '#fff' : '#94a3b8'}
                      />
                    </View>
                    <Text style={[styles.optionText, selected && styles.optionTextSelected]}>
                      {v === 'true' ? 'True' : 'False'}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          )}

          {q.question_type === 'short_answer' && (
            <TextInput
              value={answers[q.id] ?? ''}
              onChangeText={setAnswer}
              placeholder="Type your answer…"
              placeholderTextColor="#64748b"
              style={[styles.input, { marginTop: 20, minHeight: 60 }]}
              multiline
            />
          )}

          {q.question_type === 'essay' && (
            <TextInput
              value={answers[q.id] ?? ''}
              onChangeText={setAnswer}
              placeholder="Write your essay answer…"
              placeholderTextColor="#64748b"
              style={[styles.input, { marginTop: 20, minHeight: 200, textAlignVertical: 'top' }]}
              multiline
            />
          )}

          {/* Practice feedback */}
          {mode === 'practice' && currentFeedback && (
            <Animated.View
              entering={FadeIn.duration(300)}
              style={[
                styles.feedbackBox,
                currentFeedback.is_correct ? styles.feedbackCorrect : styles.feedbackWrong,
              ]}
            >
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                <Ionicons
                  name={currentFeedback.is_correct ? 'checkmark-circle' : 'close-circle'}
                  size={20}
                  color={currentFeedback.is_correct ? '#34d399' : '#f87171'}
                />
                <Text style={[
                  styles.feedbackTitle,
                  { color: currentFeedback.is_correct ? '#34d399' : '#f87171' },
                ]}>
                  {currentFeedback.is_correct ? 'Correct!' : 'Incorrect'}
                </Text>
              </View>
              {!currentFeedback.is_correct && currentFeedback.correct_answer && (
                <Text style={styles.feedbackText}>
                  Correct answer:{' '}
                  <Text style={{ color: '#34d399', fontWeight: '600' }}>
                    {currentFeedback.correct_answer}
                  </Text>
                </Text>
              )}
              {currentFeedback.explanation && (
                <Text style={styles.feedbackText}>{currentFeedback.explanation}</Text>
              )}
            </Animated.View>
          )}

          {/* Confidence picker */}
          <View style={styles.confidenceRow}>
            <Text style={styles.confidenceLabel}>How confident are you?</Text>
            <View style={{ flexDirection: 'row', gap: 8, marginTop: 8 }}>
              {([
                ['low', '😟', 'Not sure'],
                ['medium', '🤔', 'Maybe'],
                ['high', '😎', 'Confident'],
              ] as [Confidence, string, string][]).map(([level, emoji, label]) => (
                <TouchableOpacity
                  key={level}
                  onPress={() => setConfidenceLevel(level)}
                  style={[styles.confBtn, currentConfidence === level && styles.confBtnActive]}
                >
                  <Text style={styles.confEmoji}>{emoji}</Text>
                  <Text style={[styles.confLabel, currentConfidence === level && { color: '#fff' }]}>
                    {label}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>
          </View>
        </Animated.View>
      </ScrollView>

      {/* Utility bar */}
      <View style={styles.utilBar}>
        <UtilBtn
          icon={isFlagged ? 'flag' : 'flag-outline'}
          label={isFlagged ? 'Flagged' : 'Flag'}
          active={isFlagged}
          activeColor="#60a5fa"
          onPress={toggleFlag}
        />
        <UtilBtn
          icon="calculator-outline"
          label="Calc"
          onPress={() => { haptics.light(); setShowCalculator(true); }}
        />
        <UtilBtn
          icon="create-outline"
          label="Notes"
          onPress={() => { haptics.light(); setShowScratchPad(true); }}
        />
      </View>

      {/* Bottom nav */}
      <View style={styles.bottomBar}>
        <TouchableOpacity
          onPress={() => goTo(Math.max(0, currentIndex - 1))}
          disabled={currentIndex === 0}
          style={[styles.navBtn, currentIndex === 0 && styles.navBtnDisabled]}
        >
          <Ionicons name="arrow-back" size={18} color={currentIndex === 0 ? '#475569' : '#fff'} />
          <Text style={[styles.navBtnText, currentIndex === 0 && { color: '#475569' }]}>Prev</Text>
        </TouchableOpacity>

        {currentIndex < total - 1 ? (
          <TouchableOpacity onPress={() => goTo(currentIndex + 1)} style={styles.navBtnPrimary}>
            <Text style={styles.navBtnTextPrimary}>Next</Text>
            <Ionicons name="arrow-forward" size={18} color="#fff" />
          </TouchableOpacity>
        ) : (
          <TouchableOpacity onPress={() => setShowReview(true)} style={styles.submitBtn}>
            <Ionicons name="checkmark-done" size={18} color="#fff" />
            <Text style={styles.navBtnTextPrimary}>Submit</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* Question navigator */}
      <View style={styles.navigator}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={{ paddingHorizontal: 12, gap: 8 }}
        >
          {attempt.questions.map((qq, i) => {
            const isAnswered = answers[qq.id] && answers[qq.id].trim().length > 0;
            const isCurrent = i === currentIndex;
            const isFlag = flags[qq.id];
            return (
              <TouchableOpacity
                key={qq.id}
                onPress={() => goTo(i)}
                style={[
                  styles.navDot,
                  isAnswered && styles.navDotAnswered,
                  isCurrent && styles.navDotCurrent,
                  isFlag && styles.navDotFlagged,
                ]}
              >
                <Text style={[styles.navDotText, (isAnswered || isCurrent) && { color: '#fff' }]}>
                  {i + 1}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {/* Violations banner */}
      {mode === 'exam' && violations >= 2 && (
        <View style={styles.violationsBanner}>
          <Ionicons name="warning" size={14} color="#fbbf24" />
          <Text style={styles.violationsText}>
            {violations} anti-cheat violation{violations > 1 ? 's' : ''} recorded
          </Text>
        </View>
      )}

      {/* Modals */}
      <Calculator visible={showCalculator} onClose={() => setShowCalculator(false)} />
      <ScratchPad visible={showScratchPad} onClose={() => setShowScratchPad(false)} attemptId={attempt.attempt_id} />
      <ReviewModal
        visible={showReview}
        questions={attempt.questions}
        answers={answers}
        flags={flags}
        onJump={(idx) => goTo(idx)}
        onSubmit={() => { setShowReview(false); confirmSubmit(); }}
        onClose={() => setShowReview(false)}
        submitting={submitting}
      />
    </View>
  );
}

function UtilBtn({ icon, label, active, activeColor, onPress }: {
  icon: any; label: string; active?: boolean; activeColor?: string; onPress: () => void;
}) {
  return (
    <TouchableOpacity onPress={onPress} style={[styles.utilBtn, active && { backgroundColor: 'rgba(96,165,250,0.2)' }]}>
      <Ionicons name={icon} size={18} color={active ? (activeColor ?? '#60a5fa') : '#94a3b8'} />
      <Text style={[styles.utilBtnText, active && { color: activeColor ?? '#60a5fa' }]}>{label}</Text>
    </TouchableOpacity>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a', padding: 20 },
  loadingText: { color: '#94a3b8', marginTop: 12 },
  errorText: { color: '#fca5a5', fontSize: 15, marginTop: 12, textAlign: 'center' },
  backBtn: {
    marginTop: 20, paddingHorizontal: 20, paddingVertical: 10,
    backgroundColor: 'rgba(20,184,166,0.2)', borderRadius: 8,
  },
  backBtnText: { color: '#5eead4', fontWeight: '600' },

  topBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 16, paddingVertical: 12,
    borderBottomWidth: 1, borderBottomColor: 'rgba(255,255,255,0.08)',
  },
  topCenter: { flex: 1, alignItems: 'center', paddingHorizontal: 8 },
  examTitle: { fontSize: 14, fontWeight: '600', color: '#ffffff' },
  practiceTag: { fontSize: 10, color: '#60a5fa', fontWeight: '700' },
  progressText: { fontSize: 11, color: '#94a3b8', marginTop: 2 },
  ringText: { fontSize: 11, fontWeight: '700', color: '#ffffff' },

  timerStrip: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    paddingVertical: 8,
    backgroundColor: 'rgba(20,184,166,0.12)',
    borderBottomWidth: 1, borderBottomColor: 'rgba(20,184,166,0.2)',
  },
  timerStripUrgent: {
    backgroundColor: 'rgba(239,68,68,0.15)',
    borderBottomColor: 'rgba(239,68,68,0.3)',
  },
  timerText: { fontSize: 14, fontWeight: '700', color: '#5eead4', fontVariant: ['tabular-nums'] },

  questionWrap: { padding: 20 },
  qHead: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 },
  qNumber: { fontSize: 11, fontWeight: '700', color: '#5eead4', letterSpacing: 1.5 },
  flagBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 3,
    backgroundColor: 'rgba(96,165,250,0.2)', paddingHorizontal: 6, paddingVertical: 2, borderRadius: 6,
  },
  flagBadgeText: { fontSize: 9, fontWeight: '700', color: '#60a5fa' },
  qMarks: { backgroundColor: 'rgba(251,191,36,0.15)', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 6 },
  qMarksText: { fontSize: 11, color: '#fbbf24', fontWeight: '600' },
  saveStatus: { fontSize: 10, color: '#94a3b8', fontWeight: '500' },

  questionText: { fontSize: 18, color: '#ffffff', lineHeight: 26, fontWeight: '500' },

  option: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    backgroundColor: 'rgba(255,255,255,0.04)',
    padding: 14, borderRadius: 12,
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)',
  },
  optionSelected: { backgroundColor: 'rgba(20,184,166,0.15)', borderColor: '#14b8a6' },
  optionLetter: {
    width: 28, height: 28, borderRadius: 14,
    borderWidth: 1.5, borderColor: '#64748b',
    justifyContent: 'center', alignItems: 'center',
  },
  optionLetterSelected: { backgroundColor: '#14b8a6', borderColor: '#14b8a6' },
  optionLetterText: { fontSize: 13, fontWeight: '700', color: '#94a3b8' },
  optionText: { fontSize: 15, color: '#e2e8f0', flex: 1 },
  optionTextSelected: { color: '#ffffff', fontWeight: '500' },

  input: {
    backgroundColor: 'rgba(255,255,255,0.05)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)',
    borderRadius: 10, padding: 12, color: '#ffffff', fontSize: 15,
  },

  feedbackBox: { marginTop: 16, padding: 12, borderRadius: 10, borderWidth: 1 },
  feedbackCorrect: { backgroundColor: 'rgba(16,185,129,0.12)', borderColor: 'rgba(16,185,129,0.3)' },
  feedbackWrong: { backgroundColor: 'rgba(239,68,68,0.12)', borderColor: 'rgba(239,68,68,0.3)' },
  feedbackTitle: { fontSize: 14, fontWeight: '700' },
  feedbackText: { fontSize: 13, color: '#cbd5e1', marginTop: 6, lineHeight: 18 },

  confidenceRow: { marginTop: 24 },
  confidenceLabel: { fontSize: 11, color: '#94a3b8', fontWeight: '600', textTransform: 'uppercase', letterSpacing: 1 },
  confBtn: {
    flex: 1, alignItems: 'center', paddingVertical: 10,
    backgroundColor: 'rgba(255,255,255,0.04)',
    borderRadius: 10, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)',
  },
  confBtnActive: { backgroundColor: 'rgba(20,184,166,0.2)', borderColor: '#14b8a6' },
  confEmoji: { fontSize: 20 },
  confLabel: { fontSize: 10, color: '#94a3b8', fontWeight: '600', marginTop: 4, textTransform: 'uppercase' },

  utilBar: {
    flexDirection: 'row', gap: 8, paddingHorizontal: 16, paddingVertical: 8,
    borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.06)',
  },
  utilBtn: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    paddingVertical: 10, borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.04)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)',
  },
  utilBtnText: { fontSize: 12, fontWeight: '600', color: '#94a3b8' },

  bottomBar: {
    flexDirection: 'row', justifyContent: 'space-between', padding: 16, gap: 12,
    borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.08)',
  },
  navBtn: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    backgroundColor: 'rgba(255,255,255,0.06)', paddingVertical: 12, borderRadius: 10,
  },
  navBtnDisabled: { opacity: 0.5 },
  navBtnText: { color: '#ffffff', fontWeight: '600', fontSize: 14 },
  navBtnPrimary: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    backgroundColor: '#14b8a6', paddingVertical: 12, borderRadius: 10,
    shadowColor: '#14b8a6', shadowOpacity: 0.4, shadowRadius: 10,
  },
  navBtnTextPrimary: { color: '#ffffff', fontWeight: '600', fontSize: 14 },
  submitBtn: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    backgroundColor: '#059669', paddingVertical: 12, borderRadius: 10,
    shadowColor: '#059669', shadowOpacity: 0.4, shadowRadius: 10,
  },

  navigator: {
    paddingVertical: 12,
    borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.06)',
    backgroundColor: 'rgba(15,23,42,0.95)',
  },
  navDot: {
    width: 32, height: 32, borderRadius: 16,
    justifyContent: 'center', alignItems: 'center',
    backgroundColor: 'rgba(255,255,255,0.06)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)',
  },
  navDotAnswered: { backgroundColor: '#14b8a6', borderColor: '#14b8a6' },
  navDotCurrent: { borderColor: '#5eead4', borderWidth: 2 },
  navDotFlagged: { backgroundColor: 'rgba(96,165,250,0.25)', borderColor: '#60a5fa' },
  navDotText: { fontSize: 12, fontWeight: '600', color: '#94a3b8' },

  violationsBanner: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
    backgroundColor: 'rgba(251,191,36,0.15)',
    paddingVertical: 6,
    borderTopWidth: 1, borderTopColor: 'rgba(251,191,36,0.3)',
  },
  violationsText: { fontSize: 11, color: '#fbbf24', fontWeight: '600' },
});
