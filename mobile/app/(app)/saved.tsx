import { useMemo } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  View,
  Text,
  FlatList,
  TouchableOpacity,
  ActivityIndicator,
  RefreshControl,
  StyleSheet,
  Alert,
} from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import Animated, { FadeInUp } from 'react-native-reanimated';
import { examsApi, type OnlineExam } from '../../src/lib/api';
import { haptics } from '../../src/lib/haptics';
import { SubjectIcon, subjectColor } from '../../src/components/SubjectIcon';
import React from 'react';

export default function SavedExamsScreen() {
  const router = useRouter();
  const qc = useQueryClient();

  const { data, isLoading, refetch, isRefetching } = useQuery({
    queryKey: ['online-exams'],
    queryFn: examsApi.list,
  });

  const bookmarkMutation = useMutation({
    mutationFn: examsApi.toggleBookmark,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['online-exams'] }),
  });

  const bookmarked = useMemo(
    () => (data ?? []).filter((e) => e.is_bookmarked),
    [data],
  );

  const openExam = (item: OnlineExam) => {
    if (item.attempt_status === 'submitted' || item.attempt_status === 'graded') {
      if (item.attempt_id) {
        router.push(`/exam/${item.id}/result?attemptId=${item.attempt_id}`);
      }
      return;
    }
    Alert.alert(item.exam_name, 'Choose how to take this exam:', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Practice', onPress: () => router.push(`/exam/${item.id}?mode=practice`) },
      { text: 'Exam', onPress: () => router.push(`/exam/${item.id}?mode=exam`) },
    ]);
  };

  if (isLoading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.title}>Saved Exams</Text>
        <Text style={styles.subtitle}>
          {bookmarked.length} bookmarked
        </Text>
      </View>

      <FlatList
        data={bookmarked}
        keyExtractor={(item) => item.id}
        contentContainerStyle={{ padding: 16, paddingTop: 8 }}
        refreshControl={
          <RefreshControl
            refreshing={isRefetching}
            onRefresh={() => { void refetch(); }}
            tintColor="#14b8a6"
          />
        }
        ListEmptyComponent={
          <View style={styles.empty}>
            <Ionicons name="bookmark-outline" size={56} color="#475569" />
            <Text style={styles.emptyTitle}>No saved exams yet</Text>
            <Text style={styles.emptyHint}>
              Tap the star icon on any exam to save it here for quick access.
            </Text>
          </View>
        }
        renderItem={({ item, index }) => {
          const { fg } = subjectColor(item.subject);
          const done = item.attempt_status === 'submitted' || item.attempt_status === 'graded';
          return (
            <Animated.View entering={FadeInUp.delay(index * 50).duration(300)}>
              <TouchableOpacity
                onPress={() => openExam(item)}
                style={styles.card}
                activeOpacity={0.8}
              >
                <View style={[styles.strip, { backgroundColor: fg }]} />
                <View style={styles.cardBody}>
                  <View style={styles.cardTop}>
                    <SubjectIcon subject={item.subject} size={40} />
                    <View style={{ flex: 1, marginLeft: 12 }}>
                      <Text style={styles.examName} numberOfLines={1}>
                        {item.exam_name}
                      </Text>
                      <Text style={styles.examSubject} numberOfLines={1}>
                        {item.subject} · {item.grade_level}
                      </Text>
                    </View>
                    <TouchableOpacity
                      onPress={() => {
                        haptics.selection();
                        bookmarkMutation.mutate(item.id);
                      }}
                      hitSlop={10}
                    >
                      <Ionicons name="bookmark" size={20} color="#fbbf24" />
                    </TouchableOpacity>
                  </View>

                  {done && item.percentage && (
                    <View style={styles.resultRow}>
                      <Text style={styles.resultLabel}>Last score</Text>
                      <Text
                        style={[
                          styles.resultScore,
                          {
                            color:
                              Number(item.percentage) >= 50 ? '#34d399' : '#f87171',
                          },
                        ]}
                      >
                        {Number(item.percentage).toFixed(0)}%
                      </Text>
                    </View>
                  )}
                </View>
              </TouchableOpacity>
            </Animated.View>
          );
        }}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a' },
  header: { padding: 20, paddingBottom: 8 },
  title: { fontSize: 28, fontWeight: '700', color: '#ffffff', letterSpacing: -0.5 },
  subtitle: { fontSize: 13, color: '#fbbf24', marginTop: 4, fontWeight: '500' },
  card: {
    flexDirection: 'row',
    backgroundColor: 'rgba(15,23,42,0.7)',
    borderRadius: 16,
    marginBottom: 12,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: 'rgba(251,191,36,0.2)',
  },
  strip: { width: 4 },
  cardBody: { flex: 1, padding: 14 },
  cardTop: { flexDirection: 'row', alignItems: 'flex-start' },
  examName: { fontSize: 15, fontWeight: '600', color: '#ffffff' },
  examSubject: { fontSize: 12, color: '#94a3b8', marginTop: 2 },
  resultRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 10,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255,255,255,0.06)',
  },
  resultLabel: { fontSize: 11, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: 0.5 },
  resultScore: { fontSize: 16, fontWeight: '700' },
  empty: { alignItems: 'center', padding: 60 },
  emptyTitle: { fontSize: 16, fontWeight: '600', color: '#ffffff', marginTop: 16 },
  emptyHint: { fontSize: 13, color: '#64748b', marginTop: 6, textAlign: 'center', maxWidth: 260 },
});
