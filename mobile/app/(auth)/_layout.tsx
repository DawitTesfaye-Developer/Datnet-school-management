import { Stack, Redirect } from 'expo-router';
import { View, ActivityIndicator } from 'react-native';
import { useAuth } from '../../src/lib/auth';
import React from 'react';

export default function AuthLayout() {
  const { user, loading } = useAuth();

  if (loading) {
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
      </View>
    );
  }

  // Already signed in? Bounce out of the auth group immediately
  if (user) {
    return <Redirect href="/(app)/exams" />;
  }

  return <Stack screenOptions={{ headerShown: false }} />;
}
