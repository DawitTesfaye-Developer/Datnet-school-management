import { useEffect } from 'react';
import { View, ActivityIndicator, Text } from 'react-native';
import { useRouter } from 'expo-router';
import { useAuth } from '../src/lib/auth';

export default function Index() {
  const { user, loading } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (loading) return;
    if (user) {
      router.replace('/(app)/exams');
    } else {
      router.replace('/(auth)/login');
    }
  }, [user, loading, router]);

  return (
    <View
      style={{
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
        backgroundColor: '#0a0f1a',
      }}
    >
      <ActivityIndicator size="large" color="#14b8a6" />
      <Text style={{ color: '#94a3b8', marginTop: 12 }}>
        {loading ? 'Loading DATNET…' : 'Redirecting…'}
      </Text>
    </View>
  );
}
