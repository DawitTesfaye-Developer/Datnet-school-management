import { useEffect, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  Modal,
  StyleSheet,
  KeyboardAvoidingView,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { haptics } from '../lib/haptics';
import React from 'react';

type Props = { visible: boolean; onClose: () => void; attemptId: string };

export function ScratchPad({ visible, onClose, attemptId }: Props) {
  const [text, setText] = useState('');
  const storageKey = `scratch_${attemptId}`;

  useEffect(() => {
    if (!visible) return;
    (async () => {
      const saved = await AsyncStorage.getItem(storageKey);
      if (saved) setText(saved);
    })();
  }, [visible, storageKey]);

  useEffect(() => {
    if (!visible) return;
    const timer = setTimeout(() => {
      AsyncStorage.setItem(storageKey, text).catch(() => {});
    }, 500);
    return () => clearTimeout(timer);
  }, [text, visible, storageKey]);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        style={styles.backdrop}
      >
        <View style={styles.modal}>
          <View style={styles.header}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
              <Ionicons name="pencil" size={20} color="#5eead4" />
              <Text style={styles.headerTitle}>Scratch pad</Text>
            </View>
            <View style={{ flexDirection: 'row', gap: 12 }}>
              <TouchableOpacity
                onPress={() => {
                  haptics.light();
                  setText('');
                }}
                hitSlop={10}
              >
                <Ionicons name="trash-outline" size={22} color="#94a3b8" />
              </TouchableOpacity>
              <TouchableOpacity onPress={onClose} hitSlop={10}>
                <Ionicons name="checkmark" size={24} color="#14b8a6" />
              </TouchableOpacity>
            </View>
          </View>

          <TextInput
            value={text}
            onChangeText={setText}
            placeholder="Write your rough work here…"
            placeholderTextColor="#64748b"
            style={styles.input}
            multiline
            autoFocus
            textAlignVertical="top"
          />

          <Text style={styles.hint}>Auto-saved on this device. Cleared when you exit the exam.</Text>
        </View>
      </KeyboardAvoidingView>
    </Modal>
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
    height: '70%',
    borderTopWidth: 1,
    borderColor: 'rgba(45,212,191,0.3)',
  },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 },
  headerTitle: { fontSize: 18, fontWeight: '600', color: '#ffffff' },
  input: {
    flex: 1,
    backgroundColor: 'rgba(255,255,255,0.05)',
    borderRadius: 12,
    padding: 16,
    color: '#ffffff',
    fontSize: 15,
    lineHeight: 22,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.1)',
  },
  hint: { fontSize: 11, color: '#64748b', textAlign: 'center', marginTop: 12 },
});
