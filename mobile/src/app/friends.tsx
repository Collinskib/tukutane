import React, { useCallback, useEffect, useState } from 'react';
import { Animated, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { showAlert } from '../lib/sheet';
import { openChat } from '../lib/chat';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../lib/api';
import { Avatar, Btn, Card, Empty, Loading, Screen } from '../components/ui';
import PersonCard from '../components/PersonCard';
import { C, serif } from '../lib/theme';

type F = { id: number; name: string; photo: string; place: string; reqId: number };
type Sug = {
  id: number; name: string; photo: string; place: string;
  isFriend: boolean; rel: string | null; relRequester: number;
};

const NAV: [string, string, keyof typeof Ionicons.glyphMap][] = [
  ['Friends', '/friends', 'people'],
  ['Groups', '/groups', 'grid'],
  ['Invites', '/invites', 'mail'],
];

// Staggered fade+rise+scale entrance, per the reference's playful feel.
function Pop({ delay = 0, children, style }: { delay?: number; children?: React.ReactNode; style?: any }) {
  const [v] = useState(() => new Animated.Value(0));
  useEffect(() => {
    Animated.spring(v, {
      toValue: 1, delay,
      speed: 11, bounciness: 9, useNativeDriver: true,
    }).start();
  }, [v, delay]);
  return (
    <Animated.View style={[style, {
      opacity: v.interpolate({ inputRange: [0, 0.4], outputRange: [0, 1] }),
      transform: [
        { translateY: v.interpolate({ inputRange: [0, 1], outputRange: [26, 0] }) },
        { scale: v.interpolate({ inputRange: [0, 1], outputRange: [0.8, 1] }) },
      ],
    }]}>
      {children}
    </Animated.View>
  );
}

export default function Friends() {
  const [d, setD] = useState<any>(null);
  const [q, setQ] = useState('');
  const [sugs, setSugs] = useState<Sug[]>([]);
  const [sugsLoading, setSugsLoading] = useState(false);
  const [busy, setBusy] = useState(0);

  const load = useCallback(async () => {
    try {
      const d = await api('friends');
      setD(d);
      if (d.friends.length === 0) {
        setSugsLoading(true);
        try { setSugs(((await api('people')).items ?? []).slice(0, 6)); } catch { /* offline */ }
        setSugsLoading(false);
      }
    } catch { /* offline */ }
  }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));

  if (!d) return <Screen bottom><Loading /></Screen>;

  const act = async (uid: number, action: string) => {
    try { await api('friend', {}, { uid, do: action }); load(); }
    catch (e: any) { showAlert('Oops', e.message); }
  };

  const connect = async (p: Sug) => {
    if (busy === p.id) return;
    setBusy(p.id);
    try {
      await api('friend', {}, { uid: p.id, do: 'send' });
      setSugs((list) => list.map((x) => x.id === p.id ? { ...x, rel: 'pending', relRequester: -1 } : x));
    } catch (e: any) { showAlert('Oops', e.message); }
    setBusy(0);
  };

  const ql = q.trim().toLowerCase();
  const match = (p: F) => !ql || p.name.toLowerCase().includes(ql) || (p.place || '').toLowerCase().includes(ql);
  const friends = d.friends.filter(match);
  const pending = d.pending.filter(match);
  const outgoing = d.outgoing.filter(match);
  const blocked = d.blocked.filter(match);

  const Row = ({ p, children }: { p: F; children?: React.ReactNode }) => (
    <View style={s.row}>
      <Pressable style={{ flexDirection: 'row', alignItems: 'center', flex: 1 }} onPress={() => router.push(`/user/${p.id}`)}>
        <Avatar photo={p.photo} name={p.name} size={40} />
        <View style={{ marginLeft: 10, flex: 1 }}>
          <Text style={{ fontWeight: '600', color: C.ink }}>{p.name}</Text>
          {!!p.place && <Text style={{ color: C.soft, fontSize: 12 }}>{p.place}</Text>}
        </View>
      </Pressable>
      {children}
    </View>
  );

  const sugLabel = (p: Sug) =>
    p.isFriend ? 'Friends ✓' : p.rel === 'pending' ? 'Requested ✓' : 'Connect';

  return (
    <Screen pad={false} bottom>
      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 110 }} showsVerticalScrollIndicator={false}>
        <Pop>
          <View style={s.topRow}>
            <Pressable style={s.circleBtn} onPress={() => router.back()}>
              <Ionicons name="chevron-back" size={20} color={C.ink} />
            </Pressable>
          </View>
          <Text style={s.h}>Friends</Text>
          <Text style={s.hSub}>{d.friends.length} {d.friends.length === 1 ? 'person' : 'people'} in your circle</Text>
        </Pop>

        <Pop delay={60}>
          <View style={s.search}>
            <Ionicons name="search" size={16} color={C.soft} />
            <TextInput
              style={s.searchIn}
              placeholder="Search friends…"
              placeholderTextColor={C.soft}
              value={q}
              onChangeText={setQ} />
          </View>
          <View style={s.navWrap}>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 2 }}>
              {NAV.map(([label, path, icon]) => {
                const on = path === '/friends';
                return (
                  <Pressable
                    key={label}
                    style={({ pressed }) => [
                      s.navBtn, on && s.navBtnOn,
                      pressed && { opacity: 0.7 },
                    ]}
                    onPress={() => { if (!on) router.push(path); }}>
                    <Ionicons name={icon} size={13} color={on ? C.ink : C.soft} />
                    <Text style={[s.navT, on && s.navTOn]}>{label}</Text>
                  </Pressable>
                );
              })}
            </ScrollView>
          </View>
        </Pop>

        {pending.length > 0 && (
          <Pop delay={140}>
            <Text style={s.sh}>Requests ({pending.length})</Text>
            <Card>
              {pending.map((p: F) => (
                <Row key={p.id} p={p}>
                  <View style={{ flexDirection: 'row', gap: 6 }}>
                    <Btn label="Accept" small onPress={() => act(p.id, 'accept')} />
                    <Btn label="✕" small ghost onPress={() => act(p.id, 'decline')} />
                  </View>
                </Row>
              ))}
            </Card>
          </Pop>
        )}

        {friends.length > 0 ? (
          <View style={s.grid}>
            {friends.map((p: F, i: number) => (
              <Pop key={p.id} delay={160 + i * 80} style={{ width: '48%' }}>
                <PersonCard
                  index={i} style={{ width: '100%' }}
                  photo={p.photo} name={p.name} badge={p.place || undefined}
                  action="Message" actionIcon="chatbubble"
                  onAction={() => openChat(p.id)}
                  onPress={() => router.push(`/user/${p.id}`)} />
              </Pop>
            ))}
          </View>
        ) : ql ? (
          <Empty msg={`No friends match “${q}”.`} />
        ) : (
          <>
            <Empty msg="No friends yet — here are people you may know." />
            <Text style={s.sh}>People you may know</Text>
            {sugsLoading ? <Loading /> : (
              <View style={s.grid}>
                {sugs.map((p: Sug, i: number) => (
                  <Pop key={p.id} delay={160 + i * 80} style={{ width: '48%' }}>
                    <PersonCard
                      index={i} style={{ width: '100%' }}
                      photo={p.photo} name={p.name} badge={p.place || undefined}
                      action={sugLabel(p)}
                      actionIcon={p.isFriend ? 'checkmark-done' : p.rel === 'pending' ? 'time' : 'person-add'}
                      actionDisabled={p.isFriend || p.rel === 'pending'}
                      onAction={() => connect(p)}
                      onPress={() => router.push(`/user/${p.id}`)} />
                  </Pop>
                ))}
                {sugs.length === 0 && <Text style={{ color: C.soft }}>No suggestions right now.</Text>}
              </View>
            )}
            <Pressable onPress={() => router.push('/people')}><Text style={s.more}>See more people →</Text></Pressable>
          </>
        )}

        {outgoing.length > 0 && (
          <Pop delay={200}>
            <Text style={s.sh}>Sent requests</Text>
            <Card>
              {outgoing.map((p: F) => (
                <Row key={p.id} p={p}>
                  <Btn label="Cancel" small ghost onPress={() => act(p.id, 'cancel')} />
                </Row>
              ))}
            </Card>
          </Pop>
        )}

        {blocked.length > 0 && (
          <Pop delay={240}>
            <Text style={s.sh}>Blocked</Text>
            <Card>
              {blocked.map((p: F) => (
                <Row key={p.id} p={p}>
                  <Btn label="Unblock" small ghost onPress={() => act(p.id, 'unblock')} />
                </Row>
              ))}
            </Card>
          </Pop>
        )}
      </ScrollView>
      <Pop delay={480} style={s.fabWrap}>
        <Pressable
          style={({ pressed }) => [s.fab, pressed && { transform: [{ scale: 0.94 }] }]}
          onPress={() => router.push('/people')}>
          <Ionicons name="sparkles" size={18} color="#f4ab77" />
          <Text style={s.fabT}>People you may know</Text>
        </Pressable>
      </Pop>
    </Screen>
  );
}

const s = StyleSheet.create({
  topRow: { flexDirection: 'row', marginBottom: 10 },
  circleBtn: {
    width: 40, height: 40, borderRadius: 20, backgroundColor: '#fff',
    borderWidth: 1, borderColor: '#ece0d7',
    alignItems: 'center', justifyContent: 'center',
  },
  h: { fontFamily: serif, fontSize: 34, color: C.ink },
  hSub: { color: C.soft, fontSize: 13, marginTop: 2, marginBottom: 14 },
  search: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: '#fff', borderWidth: 1, borderColor: '#ece0d7',
    borderRadius: 99, paddingHorizontal: 15, paddingVertical: 12, marginBottom: 12,
  },
  searchIn: { flex: 1, color: C.ink, fontSize: 15, padding: 0 },
  navWrap: {
    backgroundColor: '#f0e8e0', borderRadius: 99, padding: 4, marginBottom: 18,
  },
  navBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    paddingHorizontal: 13, paddingVertical: 8, borderRadius: 99,
  },
  navBtnOn: {
    backgroundColor: '#fff',
    shadowColor: '#3f2c1e', shadowOpacity: 0.12, shadowRadius: 4, shadowOffset: { width: 0, height: 1 },
    elevation: 2,
  },
  navT: { fontWeight: '600', fontSize: 12.5, color: C.soft },
  navTOn: { color: C.ink, fontWeight: '700' },
  sh: { fontFamily: serif, fontSize: 18, color: C.ink, marginTop: 6, marginBottom: 10 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', marginTop: 4 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 7, gap: 8 },
  more: { color: C.green, fontWeight: '600', marginTop: 10 },
  fabWrap: { position: 'absolute', bottom: 22, right: 16 },
  fab: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: C.ink, borderRadius: 99,
    paddingHorizontal: 19, paddingVertical: 14,
    shadowColor: '#1e1b18', shadowOpacity: 0.35, shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 }, elevation: 8,
  },
  fabT: { color: '#f5ead9', fontWeight: '700', fontSize: 13.5 },
});
