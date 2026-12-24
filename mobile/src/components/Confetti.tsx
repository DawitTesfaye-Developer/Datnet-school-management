import React from 'react';
import { useEffect, useMemo } from 'react';
import { View, Dimensions, StyleSheet } from 'react-native';
import Animated, {
  useAnimatedStyle, useSharedValue, withDelay, withTiming, Easing,
} from 'react-native-reanimated';

const { width: SCREEN_W, height: SCREEN_H } = Dimensions.get('window');

const COLORS = [
  '#14b8a6', '#5eead4', '#2dd4bf',
  '#fbbf24', '#f59e0b', '#fcd34d',
  '#60a5fa', '#a78bfa', '#fb7185', '#34d399',
];

type Piece = {
  id: number;
  x: number;
  y: number;
  rotation: number;
  size: number;
  color: string;
  delay: number;
  shape: 'square' | 'circle' | 'ribbon';
};

export function Confetti({ trigger }: { trigger: boolean }) {
  const pieces = useMemo<Piece[]>(() =>
    Array.from({ length: 60 }, (_, i) => ({
      id: i,
      x: Math.random() * SCREEN_W,
      y: -30 - Math.random() * 100,
      rotation: Math.random() * 360,
      size: 6 + Math.random() * 8,
      color: COLORS[i % COLORS.length],
      delay: Math.random() * 500,
      shape: (['square', 'circle', 'ribbon'] as const)[i % 3],
    })), []);

  if (!trigger) return null;

  return (
    <View style={StyleSheet.absoluteFill} pointerEvents="none">
      {pieces.map((p) => <ConfettiPiece key={p.id} piece={p} trigger={trigger} />)}
    </View>
  );
}

function ConfettiPiece({ piece, trigger }: { piece: Piece; trigger: boolean }) {
  const ty = useSharedValue(piece.y);
  const tx = useSharedValue(piece.x);
  const rot = useSharedValue(piece.rotation);
  const opacity = useSharedValue(0);

  useEffect(() => {
    if (!trigger) return;
    opacity.value = withDelay(piece.delay, withTiming(1, { duration: 80 }));
    ty.value = withDelay(
      piece.delay,
      withTiming(SCREEN_H + 60, { duration: 2400, easing: Easing.bezier(0.3, 0.05, 0.3, 1) }),
    );
    tx.value = withDelay(
      piece.delay,
      withTiming(piece.x + (Math.random() - 0.5) * 120, { duration: 2400 }),
    );
    rot.value = withDelay(
      piece.delay,
      withTiming(piece.rotation + 720 * (Math.random() > 0.5 ? 1 : -1), { duration: 2400 }),
    );
    opacity.value = withDelay(piece.delay + 1900, withTiming(0, { duration: 500 }));
  }, [trigger]);

  const style = useAnimatedStyle(() => ({
    transform: [
      { translateX: tx.value },
      { translateY: ty.value },
      { rotate: `${rot.value}deg` },
    ],
    opacity: opacity.value,
  }));

  return (
    <Animated.View
      style={[
        styles.piece,
        {
          width: piece.shape === 'ribbon' ? piece.size * 0.4 : piece.size,
          height: piece.shape === 'ribbon' ? piece.size * 2 : piece.size,
          backgroundColor: piece.color,
          borderRadius: piece.shape === 'circle' ? piece.size / 2 : 2,
        },
        style,
      ]}
    />
  );
}

const styles = StyleSheet.create({
  piece: { position: 'absolute', top: 0, left: 0 },
});
