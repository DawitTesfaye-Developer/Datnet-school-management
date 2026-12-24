import { View, Text, StyleSheet } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import React from 'react';

const PALETTE: Record<string, { bg: string; fg: string; icon: any }> = {
  math:    { bg: 'rgba(59,130,246,0.18)',  fg: '#60a5fa', icon: 'calculator-outline' },
  maths:   { bg: 'rgba(59,130,246,0.18)',  fg: '#60a5fa', icon: 'calculator-outline' },
  english: { bg: 'rgba(139,92,246,0.18)',  fg: '#a78bfa', icon: 'book-outline' },
  physics: { bg: 'rgba(20,184,166,0.18)',  fg: '#5eead4', icon: 'flash-outline' },
  chem:    { bg: 'rgba(251,191,36,0.18)',  fg: '#fbbf24', icon: 'flask-outline' },
  chemistry: { bg: 'rgba(251,191,36,0.18)', fg: '#fbbf24', icon: 'flask-outline' },
  biology: { bg: 'rgba(16,185,129,0.18)',  fg: '#34d399', icon: 'leaf-outline' },
  amharic: { bg: 'rgba(239,68,68,0.18)',   fg: '#f87171', icon: 'language-outline' },
  history: { bg: 'rgba(245,158,11,0.18)',  fg: '#fbbf24', icon: 'time-outline' },
  geography: { bg: 'rgba(6,182,212,0.18)', fg: '#22d3ee', icon: 'earth-outline' },
  civics:  { bg: 'rgba(168,85,247,0.18)',  fg: '#c084fc', icon: 'people-outline' },
};

function pick(subject: string) {
  const key = subject.toLowerCase().trim();
  for (const k of Object.keys(PALETTE)) {
    if (key.includes(k)) return PALETTE[k];
  }
  return { bg: 'rgba(100,116,139,0.18)', fg: '#94a3b8', icon: 'document-text-outline' };
}

export function SubjectIcon({ subject, size = 40 }: { subject: string; size?: number }) {
  const { bg, fg, icon } = pick(subject);
  return (
    <View
      style={[
        styles.container,
        { width: size, height: size, backgroundColor: bg, borderRadius: size * 0.28 },
      ]}
    >
      <Ionicons name={icon} size={size * 0.5} color={fg} />
    </View>
  );
}

export function subjectColor(subject: string) {
  return pick(subject);
}

const styles = StyleSheet.create({
  container: { alignItems: 'center', justifyContent: 'center' },
});
