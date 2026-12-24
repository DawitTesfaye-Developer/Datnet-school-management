import { View, Text, TouchableOpacity, StyleSheet } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import type { Weakness } from '../lib/api';

type Props = {
  weaknesses: Weakness[];
  onPressSubject?: (subjectName: string) => void;
};

export function WeaknessPanel({ weaknesses, onPressSubject }: Props) {
  if (weaknesses.length === 0) {
    return (
      <View style={styles.empty}>
        <Ionicons name="trophy-outline" size={40} color="#34d399" />
        <Text style={styles.emptyTitle}>All subjects passing</Text>
        <Text style={styles.emptyText}>
          Keep it up — no weak subjects detected.
        </Text>
      </View>
    );
  }

  return (
    <View style={styles.container}>
      {weaknesses.map((w, i) => {
        const style = {
          struggling: { color: '#f87171', bg: 'rgba(239,68,68,0.15)', icon: 'alert-circle' },
          close: { color: '#fbbf24', bg: 'rgba(251,191,36,0.15)', icon: 'warning' },
          passing: { color: '#34d399', bg: 'rgba(16,185,129,0.15)', icon: 'checkmark-circle' },
        }[w.status];

        const trend = w.trend;
        const trendIcon = trend === null ? null : trend > 0 ? 'trending-up' : trend < 0 ? 'trending-down' : 'remove';
        const trendColor = trend === null ? '#64748b' : trend > 0 ? '#34d399' : trend < 0 ? '#f87171' : '#94a3b8';

        return (
          <TouchableOpacity
            key={w.subject_id}
            onPress={() => onPressSubject?.(w.subject_name)}
            style={styles.row}
            activeOpacity={0.7}
          >
            <View style={[styles.rankBadge, { backgroundColor: style.bg }]}>
              <Text style={[styles.rankText, { color: style.color }]}>{i + 1}</Text>
            </View>

            <View style={{ flex: 1, marginLeft: 12 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                <Text style={styles.subject}>{w.subject_name}</Text>
                <View style={[styles.statusPill, { backgroundColor: style.bg }]}>
                  <Ionicons name={style.icon as any} size={11} color={style.color} />
                  <Text style={[styles.statusText, { color: style.color }]}>
                    {w.status === 'struggling' ? 'NEEDS WORK' : 'CLOSE'}
                  </Text>
                </View>
              </View>

              <View style={styles.statsRow}>
                <Text style={styles.statText}>
                  <Text style={[styles.statValue, { color: style.color }]}>
                    {w.average.toFixed(1)}%
                  </Text>
                  {' '}avg · best {w.best.toFixed(0)}%
                </Text>
                {trendIcon && (
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 2 }}>
                    <Ionicons name={trendIcon as any} size={11} color={trendColor} />
                    <Text style={[styles.trendText, { color: trendColor }]}>
                      {trend! > 0 ? '+' : ''}{trend!.toFixed(1)}%
                    </Text>
                  </View>
                )}
              </View>

              <Text style={styles.hint}>
                {w.gap_to_pass.toFixed(1)}% below pass mark · try {w.attempts_needed} more practice attempt{w.attempts_needed !== 1 ? 's' : ''}
              </Text>
            </View>

            <Ionicons name="chevron-forward" size={18} color="#64748b" />
          </TouchableOpacity>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: 10 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 14,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.06)',
  },
  rankBadge: {
    width: 34,
    height: 34,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  rankText: { fontSize: 14, fontWeight: '700' },
  subject: { fontSize: 15, fontWeight: '600', color: '#ffffff' },
  statusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  statusText: { fontSize: 9, fontWeight: '700', letterSpacing: 0.5 },
  statsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 6,
  },
  statText: { fontSize: 12, color: '#94a3b8' },
  statValue: { fontWeight: '700' },
  trendText: { fontSize: 11, fontWeight: '600' },
  hint: { fontSize: 11, color: '#64748b', marginTop: 4 },
  empty: { alignItems: 'center', padding: 30 },
  emptyTitle: { fontSize: 15, fontWeight: '600', color: '#ffffff', marginTop: 12 },
  emptyText: { fontSize: 13, color: '#94a3b8', marginTop: 6, textAlign: 'center' },
});
