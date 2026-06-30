/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

export interface PanelConfig {
  primaryColor: string;
  themeMode: 'light' | 'dark' | 'glass';
  isWalletActive: boolean;
  isClubActive: boolean;
  isTicketingActive: boolean;
  isSmsLoginActive: boolean;
  isNotificationActive: boolean;
  storeName: string;
}

export interface TicketMessage {
  id: string;
  sender: 'user' | 'agent' | 'system';
  text: string;
  timestamp: string;
}

export interface Ticket {
  id: string;
  subject: string;
  department: string;
  status: 'open' | 'pending' | 'resolved';
  priority: 'low' | 'medium' | 'high';
  lastUpdate: string;
  messages: TicketMessage[];
}

export interface Transaction {
  id: string;
  amount: number;
  type: 'deposit' | 'charge' | 'reward';
  description: string;
  date: string;
  status: 'completed' | 'pending' | 'failed';
}

export interface ClubPoint {
  id: string;
  title: string;
  points: number;
  type: 'earn' | 'spend';
  date: string;
}

export interface Address {
  id: string;
  title: string;
  receiverName: string;
  phone: string;
  state: string;
  city: string;
  postalCode: string;
  addressLine: string;
}

export interface OrderItem {
  name: string;
  qty: number;
  price: number;
}

export interface Order {
  id: string;
  trackingCode: string;
  date: string;
  status: 'processing' | 'shipped' | 'delivered' | 'cancelled';
  total: number;
  items: OrderItem[];
  timeline: { title: string; desc: string; date: string; active: boolean }[];
}

export interface Log {
  id: string;
  user: string;
  action: string;
  ip: string;
  date: string;
  device: string;
}

export interface Notification {
  id: string;
  title: string;
  message: string;
  type: 'public' | 'private';
  date: string;
}
