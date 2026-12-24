import { useState } from 'react';
import { View, Text, TouchableOpacity, Modal, StyleSheet } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { haptics } from '../lib/haptics';
import React from 'react';

type Props = { visible: boolean; onClose: () => void };

export function Calculator({ visible, onClose }: Props) {
  const [display, setDisplay] = useState('0');
  const [previous, setPrevious] = useState<number | null>(null);
  const [operator, setOperator] = useState<string | null>(null);
  const [waitingForOperand, setWaitingForOperand] = useState(false);

  const inputDigit = (digit: string) => {
    haptics.light();
    if (waitingForOperand) {
      setDisplay(digit);
      setWaitingForOperand(false);
    } else {
      setDisplay(display === '0' ? digit : display + digit);
    }
  };

  const inputDot = () => {
    haptics.light();
    if (waitingForOperand) {
      setDisplay('0.');
      setWaitingForOperand(false);
    } else if (!display.includes('.')) {
      setDisplay(display + '.');
    }
  };

  const clear = () => {
    haptics.light();
    setDisplay('0');
    setPrevious(null);
    setOperator(null);
    setWaitingForOperand(false);
  };

  const backspace = () => {
    haptics.light();
    if (display.length > 1) setDisplay(display.slice(0, -1));
    else setDisplay('0');
  };

  const compute = (a: number, b: number, op: string): number => {
    switch (op) {
      case '+': return a + b;
      case '-': return a - b;
      case '×': return a * b;
      case '÷': return b === 0 ? 0 : a / b;
      default: return b;
    }
  };

  const handleOperator = (op: string) => {
    haptics.light();
    const value = parseFloat(display);
    if (previous === null || operator === null) {
      setPrevious(value);
      setOperator(op);
      setWaitingForOperand(true);
    } else if (!waitingForOperand) {
      const result = compute(previous, value, operator);
      setDisplay(String(result));
      setPrevious(result);
      setOperator(op);
      setWaitingForOperand(true);
    } else {
      setOperator(op);
    }
  };

  const equals = () => {
    haptics.medium();
    if (previous === null || operator === null) return;
    const value = parseFloat(display);
    setDisplay(String(compute(previous, value, operator)));
    setPrevious(null);
    setOperator(null);
    setWaitingForOperand(true);
  };

  const sqrt = () => {
    haptics.light();
    setDisplay(String(Math.sqrt(parseFloat(display))));
  };

  const percent = () => {
    haptics.light();
    setDisplay(String(parseFloat(display) / 100));
  };

  const negate = () => {
    haptics.light();
    setDisplay(String(parseFloat(display) * -1));
  };

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={styles.modal}>
          <View style={styles.header}>
            <Text style={styles.headerTitle}>Calculator</Text>
            <TouchableOpacity onPress={onClose} hitSlop={10}>
              <Ionicons name="close" size={24} color="#94a3b8" />
            </TouchableOpacity>
          </View>

          <View style={styles.display}>
            <Text style={styles.displayText} numberOfLines={1} adjustsFontSizeToFit>
              {display}
            </Text>
          </View>

          <View style={styles.grid}>
            <Btn label="C" onPress={clear} style={styles.fnBtn} />
            <Btn label="±" onPress={negate} style={styles.fnBtn} />
            <Btn label="%" onPress={percent} style={styles.fnBtn} />
            <Btn label="÷" onPress={() => handleOperator('÷')} style={styles.opBtn} />

            <Btn label="7" onPress={() => inputDigit('7')} />
            <Btn label="8" onPress={() => inputDigit('8')} />
            <Btn label="9" onPress={() => inputDigit('9')} />
            <Btn label="×" onPress={() => handleOperator('×')} style={styles.opBtn} />

            <Btn label="4" onPress={() => inputDigit('4')} />
            <Btn label="5" onPress={() => inputDigit('5')} />
            <Btn label="6" onPress={() => inputDigit('6')} />
            <Btn label="-" onPress={() => handleOperator('-')} style={styles.opBtn} />

            <Btn label="1" onPress={() => inputDigit('1')} />
            <Btn label="2" onPress={() => inputDigit('2')} />
            <Btn label="3" onPress={() => inputDigit('3')} />
            <Btn label="+" onPress={() => handleOperator('+')} style={styles.opBtn} />

            <Btn label="√" onPress={sqrt} style={styles.fnBtn} />
            <Btn label="0" onPress={() => inputDigit('0')} />
            <Btn label="." onPress={inputDot} />
            <Btn label="=" onPress={equals} style={styles.equalBtn} />
          </View>

          <TouchableOpacity onPress={backspace} style={styles.backspace} hitSlop={10}>
            <Ionicons name="backspace-outline" size={20} color="#94a3b8" />
            <Text style={styles.backspaceText}>Backspace</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  );
}

function Btn({ label, onPress, style }: { label: string; onPress: () => void; style?: any }) {
  return (
    <TouchableOpacity onPress={onPress} style={[styles.btn, style]} activeOpacity={0.7}>
      <Text style={styles.btnText}>{label}</Text>
    </TouchableOpacity>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.7)', justifyContent: 'flex-end' },
  modal: {
    backgroundColor: '#0f172a',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    padding: 20,
    paddingBottom: 40,
    borderTopWidth: 1,
    borderColor: 'rgba(45,212,191,0.3)',
  },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 },
  headerTitle: { fontSize: 18, fontWeight: '600', color: '#ffffff' },
  display: {
    backgroundColor: 'rgba(255,255,255,0.05)',
    borderRadius: 12,
    padding: 20,
    marginBottom: 16,
    alignItems: 'flex-end',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.1)',
  },
  displayText: { fontSize: 36, fontWeight: '700', color: '#ffffff', fontVariant: ['tabular-nums'] },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  btn: {
    width: '23%',
    aspectRatio: 1.4,
    backgroundColor: 'rgba(255,255,255,0.06)',
    borderRadius: 12,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.08)',
  },
  fnBtn: { backgroundColor: 'rgba(100,116,139,0.2)' },
  opBtn: { backgroundColor: 'rgba(20,184,166,0.2)', borderColor: 'rgba(20,184,166,0.4)' },
  equalBtn: { backgroundColor: '#14b8a6', borderColor: '#14b8a6' },
  btnText: { fontSize: 20, fontWeight: '600', color: '#ffffff' },
  backspace: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginTop: 12,
    paddingVertical: 8,
  },
  backspaceText: { color: '#94a3b8', fontSize: 12 },
});
