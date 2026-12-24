import {
  View,
  Text,
  TouchableOpacity,
  Modal,
  ScrollView,
  StyleSheet,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import type { ExamQuestion } from '../lib/api';
import { haptics } from '../lib/haptics';
import React from 'react';

type Props = {
  visible: boolean;
  questions: ExamQuestion[];
  answers: Record<string, string>;
  flags: Record<string, boolean>;
  onJump: (index: number) => void;
  onSubmit: () => void;
  onClose: () => void;
  submitting: boolean;
};

export function ReviewModal({
  visible,
  questions,
  answers,
  flags,
  onJump,
  onSubmit,
  onClose,
  submitting,
}: Props) {
  const unanswered = questions.filter((q) => !answers[q.id] || !answers[q.id].trim());
  const flagged = questions.filter((q) => flags[q.id]);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={styles.modal}>
          <View style={styles.header}>
            <Text style={styles.headerTitle}>Review your answers</Text>
            <TouchableOpacity onPress={onClose} hitSlop={10}>
              <Ionicons name="close" size={24} color="#94a3b8" />
            </TouchableOpacity>
          </View>

          <View style={styles.summary}>
            <SummaryStat
              label="Answered"
              value={`${questions.length - unanswered.length}/${questions.length}`}
              color="#34d399"
            />
            <SummaryStat
              label="Unanswered"
              value={String(unanswered.length)}
              color={unanswered.length > 0 ? '#fbbf24' : '#94a3b8'}
            />
            <SummaryStat
              label="Flagged"
              value={String(flagged.length)}
              color={flagged.length > 0 ? '#60a5fa' : '#94a3b8'}
            />
          </View>

          <ScrollView style={styles.list} contentContainerStyle={{ padding: 12 }}>
            {questions.map((q, idx) => {
              const answer = answers[q.id];
              const isAnswered = answer && answer.trim().length > 0;
              const isFlagged = flags[q.id];
              return (
                <TouchableOpacity
                  key={q.id}
                  onPress={() => {
                    haptics.light();
                    onJump(idx);
                    onClose();
                  }}
                  style={styles.row}
                  activeOpacity={0.7}
                >
                  <View style={[styles.rowNum, isAnswered ? styles.rowNumAnswered : styles.rowNumUnanswered]}>
                    <Text style={styles.rowNumText}>{idx + 1}</Text>
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.rowText} numberOfLines={1}>
                      {q.question_text}
                    </Text>
                    <Text style={styles.rowAnswer} numberOfLines={1}>
                      {isAnswered ? `Your answer: ${answer}` : 'Not answered'}
                    </Text>
                  </View>
                  {isFlagged && <Ionicons name="flag" size={18} color="#60a5fa" />}
                </TouchableOpacity>
              );
            })}
          </ScrollView>

          <View style={styles.actions}>
            <TouchableOpacity onPress={onClose} style={styles.cancelBtn}>
              <Text style={styles.cancelText}>Keep working</Text>
            </TouchableOpacity>
            <TouchableOpacity
              onPress={() => {
                haptics.medium();
                onSubmit();
              }}
              disabled={submitting}
              style={styles.submitBtn}
            >
              {submitting ? (
                <Text style={styles.submitText}>Submitting…</Text>
              ) : (
                <>
                  <Ionicons name="checkmark-done" size={18} color="#fff" />
                  <Text style={styles.submitText}>
                    Submit{unanswered.length > 0 ? ` (${unanswered.length} empty)` : ''}
                  </Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </Modal>
  );
}

function SummaryStat({ label, value, color }: { label: string; value: string; color: string }) {
  return (
    <View style={{ flex: 1, alignItems: 'center' }}>
      <Text style={[styles.summaryValue, { color }]}>{value}</Text>
      <Text style={styles.summaryLabel}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.75)', justifyContent: 'flex-end' },
  modal: {
    backgroundColor: '#0f172a',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    paddingTop: 20,
    height: '85%',
    borderTopWidth: 1,
    borderColor: 'rgba(45,212,191,0.3)',
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 20,
    marginBottom: 16,
  },
  headerTitle: { fontSize: 18, fontWeight: '600', color: '#ffffff' },
  summary: {
    flexDirection: 'row',
    paddingHorizontal: 20,
    paddingVertical: 12,
    borderTopWidth: 1,
    borderBottomWidth: 1,
    borderColor: 'rgba(255,255,255,0.08)',
  },
  summaryValue: { fontSize: 20, fontWeight: '700' },
  summaryLabel: {
    fontSize: 10,
    color: '#94a3b8',
    textTransform: 'uppercase',
    letterSpacing: 1,
    marginTop: 2,
  },
  list: { flex: 1 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    padding: 12,
    marginBottom: 8,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.06)',
  },
  rowNum: {
    width: 32,
    height: 32,
    borderRadius: 16,
    justifyContent: 'center',
    alignItems: 'center',
  },
  rowNumAnswered: { backgroundColor: 'rgba(20,184,166,0.3)' },
  rowNumUnanswered: { backgroundColor: 'rgba(251,191,36,0.3)' },
  rowNumText: { fontSize: 13, fontWeight: '700', color: '#ffffff' },
  rowText: { fontSize: 14, fontWeight: '500', color: '#e2e8f0' },
  rowAnswer: { fontSize: 12, color: '#94a3b8', marginTop: 2 },
  actions: {
    flexDirection: 'row',
    gap: 12,
    padding: 20,
    paddingBottom: 32,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255,255,255,0.08)',
  },
  cancelBtn: {
    flex: 1,
    paddingVertical: 14,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.06)',
    alignItems: 'center',
  },
  cancelText: { color: '#ffffff', fontWeight: '600', fontSize: 14 },
  submitBtn: {
    flex: 1.2,
    flexDirection: 'row',
    gap: 6,
    paddingVertical: 14,
    borderRadius: 10,
    backgroundColor: '#059669',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#059669',
    shadowOpacity: 0.4,
    shadowRadius: 12,
  },
  submitText: { color: '#ffffff', fontWeight: '600', fontSize: 14 },
});
