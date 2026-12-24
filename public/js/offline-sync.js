/**
 * FishingLog Offline Sync Manager
 * Handles IndexedDB storage, Client UUID generation, and Background/Manual Sync.
 */

const DB_NAME = 'FishingLogOfflineDB';
const DB_VERSION = 1;
const STORE_NAME = 'pending_catches';
const REF_STORE = 'reference_data';

class OfflineSyncManager {
  constructor() {
    this.db = null;
    this.dbPromise = null;
    this.refFetchPromise = null;
    this.isSyncing = false;
    this.initDB();
  }

  getApiEndpoint() {
    return localStorage.getItem('fishinglog_api_endpoint') || (window.location.origin + '/api/v1');
  }

  setApiEndpoint(url) {
    localStorage.setItem('fishinglog_api_endpoint', url);
  }

  generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
      const r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
      return v.toString(16);
    });
  }

  async initDB() {
    if (this.db) return this.db;
    if (this.dbPromise) return this.dbPromise;

    this.dbPromise = new Promise((resolve, reject) => {
      const request = indexedDB.open(DB_NAME, DB_VERSION);

      request.onupgradeneeded = (event) => {
        const db = event.target.result;
        if (!db.objectStoreNames.contains(STORE_NAME)) {
          db.createObjectStore(STORE_NAME, { keyPath: 'client_id' });
        }
        if (!db.objectStoreNames.contains(REF_STORE)) {
          db.createObjectStore(REF_STORE, { keyPath: 'id' });
        }
      };

      request.onsuccess = (event) => {
        this.db = event.target.result;
        this.updateSyncBadge();
        this.fetchAndCacheReferenceData();
        resolve(this.db);
      };

      request.onerror = (event) => {
        this.dbPromise = null;
        console.error('IndexedDB init error:', event.target.error);
        reject(event.target.error);
      };
    });

    return this.dbPromise;
  }

  async saveCatchOffline(catchData) {
    if (!this.db) await this.initDB();

    if (!catchData.client_id) {
      catchData.client_id = this.generateUUID();
    }
    catchData.queued_at = new Date().toISOString();

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const req = store.put(catchData);

      req.onsuccess = () => {
        this.updateSyncBadge();
        resolve(catchData);
      };
      req.onerror = (e) => reject(e.target.error);
    });
  }

  async getPendingCatches() {
    if (!this.db) await this.initDB();

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction(STORE_NAME, 'readonly');
      const store = tx.objectStore(STORE_NAME);
      const req = store.getAll();

      req.onsuccess = () => resolve(req.result || []);
      req.onerror = (e) => reject(e.target.error);
    });
  }

  async removePendingCatch(clientId) {
    if (!this.db) await this.initDB();

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const req = store.delete(clientId);

      req.onsuccess = () => {
        this.updateSyncBadge();
        resolve();
      };
      req.onerror = (e) => reject(e.target.error);
    });
  }

  async clearQueue() {
    if (!this.db) await this.initDB();

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const req = store.clear();

      req.onsuccess = () => {
        this.updateSyncBadge();
        resolve();
      };
      req.onerror = (e) => reject(e.target.error);
    });
  }

  async updateSyncBadge() {
    const pending = await this.getPendingCatches();
    const count = pending.length;

    // Legacy DOM elements
    const badgeEl = document.getElementById('offline-sync-badge');
    const badgeCountEl = document.getElementById('offline-sync-count');
    if (badgeEl && badgeCountEl) {
      if (count > 0) {
        badgeCountEl.textContent = count;
        badgeEl.style.display = 'inline-flex';
      } else {
        badgeEl.style.display = 'none';
      }
    }

    // Dispatch reactive events for Livewire & Alpine components
    window.dispatchEvent(new CustomEvent('offline-queue-updated', {
      detail: { count: count, pending: pending }
    }));

    if (window.Livewire) {
      try {
        window.Livewire.dispatch('offline-queue-updated', { count: count });
      } catch (e) {
        // Livewire may not be initialized yet
      }
    }
  }

  async fetchAndCacheReferenceData(force = false) {
    if (!navigator.onLine) return;
    if (this.refFetchPromise) return this.refFetchPromise;

    // Throttle reference-data refreshes to once every 15 minutes unless forced
    const TTL_MS = 15 * 60 * 1000;
    const lastFetched = parseInt(localStorage.getItem('fishinglog_ref_data_ts') || '0', 10);
    if (!force && lastFetched > 0 && (Date.now() - lastFetched) < TTL_MS && localStorage.getItem('fishinglog_ref_data')) {
      return;
    }

    this.refFetchPromise = (async () => {
      try {
        const response = await fetch('/api/v1/reference-data', {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        });
        if (response.status === 401 || response.status === 403) {
          return;
        }
        if (response.ok) {
          const data = await response.json();
          localStorage.setItem('fishinglog_ref_data', JSON.stringify(data));
          localStorage.setItem('fishinglog_ref_data_ts', String(Date.now()));
        }
      } catch (err) {
        console.log('Using cached reference data due to offline status:', err);
      }
    })().finally(() => {
      this.refFetchPromise = null;
    });

    return this.refFetchPromise;
  }

  getCachedReferenceData() {
    const raw = localStorage.getItem('fishinglog_ref_data');
    return raw ? JSON.parse(raw) : null;
  }

  async syncNow() {
    if (this.isSyncing) return { success: false, syncedCount: 0, message: 'Sync already in progress' };
    if (!navigator.onLine) {
      window.dispatchEvent(new CustomEvent('offline-sync-error', {
        detail: { message: 'Device is offline. Connect to Wi-Fi/cellular network to sync catches.' }
      }));
      return { success: false, syncedCount: 0, message: 'Device is offline' };
    }

    this.isSyncing = true;
    window.dispatchEvent(new CustomEvent('offline-sync-started'));

    const pending = await this.getPendingCatches();

    if (pending.length === 0) {
      this.isSyncing = false;
      this.updateSyncBadge();
      window.dispatchEvent(new CustomEvent('offline-sync-completed', {
        detail: { syncedCount: 0, remainingCount: 0 }
      }));
      return { success: true, syncedCount: 0, message: 'Queue is empty' };
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    let syncedCount = 0;

    for (const record of pending) {
      try {
        const res = await fetch('/api/v1/records', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken || ''
          },
          body: JSON.stringify(record)
        });

        if (res.ok || res.status === 200 || res.status === 201) {
          await this.removePendingCatch(record.client_id);
          syncedCount++;
        }
      } catch (err) {
        console.error('Error syncing record:', record.client_id, err);
      }
    }

    this.isSyncing = false;
    await this.updateSyncBadge();

    const remaining = await this.getPendingCatches();

    window.dispatchEvent(new CustomEvent('offline-sync-completed', {
      detail: { syncedCount: syncedCount, remainingCount: remaining.length }
    }));

    if (window.Livewire) {
      try {
        window.Livewire.dispatch('offline-sync-completed', { syncedCount: syncedCount, remainingCount: remaining.length });
        window.Livewire.dispatch('refresh-records');
      } catch (e) {
        // Safe fallback
      }
    }

    if (syncedCount > 0) {
      this.showSyncToast(syncedCount);
      const banner = document.getElementById('offline-sync-alert');
      if (banner) {
        banner.textContent = `🎉 Successfully synced ${syncedCount} catch(es) to server!`;
        banner.classList.remove('hidden');
        setTimeout(() => banner.classList.add('hidden'), 4000);
      }
    }

    return { success: true, syncedCount: syncedCount, remainingCount: remaining.length };
  }

  showSyncToast(syncedCount) {
    let toast = document.getElementById('offline-sync-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'offline-sync-toast';
      toast.className = 'fixed bottom-5 right-5 z-50 bg-slate-900 text-white p-4 rounded-2xl shadow-2xl border border-slate-800 flex items-start gap-3 transition-all duration-300 transform translate-y-full opacity-0 max-w-sm';
      document.body.appendChild(toast);
    }

    toast.innerHTML = `
      <div class="w-10 h-10 rounded-xl bg-teal-500/20 border border-teal-500/30 text-teal-400 flex items-center justify-center shrink-0">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
      </div>
      <div class="flex-1 space-y-1">
        <h4 class="font-bold text-sm text-white">⛵ Offline Catches Synced!</h4>
        <p class="text-xs text-slate-400">Uploaded <strong>${syncedCount}</strong> field catch(es) to server.</p>
        <div class="pt-1.5 flex items-center gap-2">
          <a href="/record/offline-review" class="text-xs font-bold text-teal-400 hover:text-teal-300 underline">Review Synced Catches →</a>
          <button onclick="document.getElementById('offline-sync-toast').classList.add('translate-y-full', 'opacity-0')" class="text-xs text-slate-500 hover:text-slate-400 px-2 py-0.5 rounded">Dismiss</button>
        </div>
      </div>
    `;

    setTimeout(() => {
      toast.classList.remove('translate-y-full', 'opacity-0');
    }, 100);

    setTimeout(() => {
      toast.classList.add('translate-y-full', 'opacity-0');
    }, 8000);
  }
}

window.offlineSyncManager = new OfflineSyncManager();

window.addEventListener('online', () => {
  console.log('Network connected. Triggering auto-sync...');
  window.dispatchEvent(new CustomEvent('network-status-changed', { detail: { online: true } }));
  window.offlineSyncManager.syncNow();
});

window.addEventListener('offline', () => {
  console.log('Network disconnected. Entering boat mode...');
  window.dispatchEvent(new CustomEvent('network-status-changed', { detail: { online: false } }));
});
