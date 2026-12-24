import { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  StyleSheet,
  ScrollView,
} from 'react-native';
import { useRouter } from 'expo-router';
import { useAuth } from '../../src/lib/auth';
import { haptics } from '../../src/lib/haptics';
import React from 'react';

export default function LoginScreen() {
  const { signIn } = useAuth();
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const onSubmit = async () => {
    haptics.light();
    setError(null);
    setLoading(true);
    try {
      await signIn(email.trim(), password);
      haptics.success();
      // Explicit navigation — AuthLayout will also redirect, but this fires immediately
      router.replace('/(app)/exams');
    } catch (e: unknown) {
      haptics.error();
      setError(e instanceof Error ? e.message : 'Sign in failed');
    } finally {
      setLoading(false);
    }
  };

  return (
    <KeyboardAvoidingView
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      style={{ flex: 1, backgroundColor: '#0a0f1a' }}
    >
      <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled">
        <View style={styles.card}>
          <View style={styles.logoRow}>
            <View style={styles.logoMark}>
              <Text style={styles.logoLetter}>D</Text>
              <View style={styles.logoDot} />
            </View>
            <Text style={styles.brand}>DATNET</Text>
            <Text style={styles.brandSub}>EXAM · v2</Text>
          </View>

          <Text style={styles.title}>Sign in</Text>
          <Text style={styles.subtitle}>Use your DATNET student account</Text>

          <View style={styles.field}>
            <Text style={styles.label}>Email</Text>
            <TextInput
              value={email}
              onChangeText={setEmail}
              autoCapitalize="none"
              autoCorrect={false}
              keyboardType="email-address"
              placeholder="student@school.edu.et"
              placeholderTextColor="#64748b"
              style={styles.input}
            />
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>Password</Text>
            <TextInput
              value={password}
              onChangeText={setPassword}
              secureTextEntry
              placeholder="••••••••"
              placeholderTextColor="#64748b"
              style={styles.input}
              onSubmitEditing={onSubmit}
            />
          </View>

          {error && <Text style={styles.error}>{error}</Text>}

          <TouchableOpacity onPress={onSubmit} disabled={loading} style={styles.button}>
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <Text style={styles.buttonText}>Sign in</Text>
            )}
          </TouchableOpacity>

          <Text style={styles.hint}>Grade 12 exam practice & mock exams</Text>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  scroll: { flexGrow: 1, justifyContent: 'center', padding: 20 },
  card: {
    backgroundColor: 'rgba(15, 23, 42, 0.9)',
    borderRadius: 24,
    padding: 28,
    borderWidth: 1,
    borderColor: 'rgba(45, 212, 191, 0.25)',
  },
  logoRow: { alignItems: 'center', marginBottom: 24 },
  logoMark: {
    width: 64,
    height: 64,
    borderRadius: 16,
    backgroundColor: '#14b8a6',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#14b8a6',
    shadowOpacity: 0.5,
    shadowRadius: 20,
    shadowOffset: { width: 0, height: 0 },
  },
  logoLetter: { fontSize: 34, fontWeight: '700', color: '#ffffff' },
  logoDot: {
    position: 'absolute',
    top: -4,
    right: -4,
    width: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: '#fbbf24',
  },
  brand: { fontSize: 24, fontWeight: '700', color: '#ffffff', marginTop: 12, letterSpacing: -0.5 },
  brandSub: { fontSize: 10, fontWeight: '700', color: '#5eead4', letterSpacing: 2, marginTop: 4 },
  title: { fontSize: 20, fontWeight: '600', color: '#ffffff', marginBottom: 4 },
  subtitle: { fontSize: 13, color: '#94a3b8', marginBottom: 24 },
  field: { marginBottom: 16 },
  label: { fontSize: 12, color: '#cbd5e1', marginBottom: 6, fontWeight: '500' },
  input: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 10,
    padding: 12,
    color: '#ffffff',
    fontSize: 15,
  },
  button: {
    backgroundColor: '#14b8a6',
    borderRadius: 10,
    padding: 14,
    alignItems: 'center',
    marginTop: 8,
    shadowColor: '#14b8a6',
    shadowOpacity: 0.5,
    shadowRadius: 14,
  },
  buttonText: { color: '#ffffff', fontSize: 15, fontWeight: '600' },
  error: { color: '#fca5a5', fontSize: 13, marginBottom: 12, textAlign: 'center' },
  hint: { fontSize: 11, color: '#64748b', textAlign: 'center', marginTop: 20 },
});
