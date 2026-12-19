package com.bexaplus.simping.relay

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Insert
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import com.bexaplus.simping.api.KeySet
import com.bexaplus.simping.api.LineDto
import java.util.concurrent.ConcurrentHashMap

/** A queued SMS. [payload] is the vault-encrypted message JSON: nothing readable is stored. */
@Entity(tableName = "pending_events")
class PendingEvent(
    @PrimaryKey val id: String,
    val subscriptionId: Int,
    val receivedAtMillis: Long,
    val payload: ByteArray,
    val attempts: Int,
    val createdAtMillis: Long,
)

interface PendingStore {
    suspend fun insert(event: PendingEvent)
    suspend fun oldestFirst(): List<PendingEvent>
    suspend fun delete(id: String)
    suspend fun bumpAttempts(id: String)
    suspend fun clear()
}

@Dao
interface PendingDao : PendingStore {
    @Insert
    override suspend fun insert(event: PendingEvent)

    @Query("SELECT * FROM pending_events ORDER BY receivedAtMillis, createdAtMillis LIMIT 500")
    override suspend fun oldestFirst(): List<PendingEvent>

    @Query("DELETE FROM pending_events WHERE id = :id")
    override suspend fun delete(id: String)

    @Query("UPDATE pending_events SET attempts = attempts + 1 WHERE id = :id")
    override suspend fun bumpAttempts(id: String)

    @Query("DELETE FROM pending_events")
    override suspend fun clear()
}

@Database(entities = [PendingEvent::class], version = 1, exportSchema = false)
abstract class RelayDb : RoomDatabase() {
    abstract fun pending(): PendingDao
}

class MemoryPendingStore : PendingStore {
    private val rows = mutableListOf<PendingEvent>()
    override suspend fun insert(event: PendingEvent) { synchronized(rows) { rows += event } }
    override suspend fun oldestFirst() = synchronized(rows) { rows.sortedWith(compareBy({ it.receivedAtMillis }, { it.createdAtMillis })) }
    override suspend fun delete(id: String) { synchronized(rows) { rows.removeAll { it.id == id } } }
    override suspend fun bumpAttempts(id: String) {
        synchronized(rows) {
            val i = rows.indexOfFirst { it.id == id }
            if (i >= 0) rows[i].let { rows[i] = PendingEvent(it.id, it.subscriptionId, it.receivedAtMillis, it.payload, it.attempts + 1, it.createdAtMillis) }
        }
    }
    override suspend fun clear() { synchronized(rows) { rows.clear() } }
}

/** The account's lines on this phone, looked up by SIM subscription id. */
interface LineMap {
    fun lineFor(subscriptionId: Int): LineDto?
    fun all(): List<LineDto>
    fun update(lines: List<LineDto>)
    fun markInactive(lineId: Long)
}

open class MemoryLineMap : LineMap {
    @Volatile protected var lines: List<LineDto> = emptyList()
    override fun lineFor(subscriptionId: Int) = lines.firstOrNull { it.subscriptionId == subscriptionId }
    override fun all() = lines
    override fun update(lines: List<LineDto>) { this.lines = lines }
    override fun markInactive(lineId: Long) { update(lines.map { if (it.id == lineId) it.copy(status = "inactive") else it }) }
}

interface KeyCache {
    fun get(lineId: Long): KeySet?
    fun put(lineId: Long, keys: KeySet)
    fun clear()
}

/** Keys are refetched after the process restarts; the server answers 409 if they went stale. */
class MemoryKeyCache : KeyCache {
    private val map = ConcurrentHashMap<Long, KeySet>()
    override fun get(lineId: Long) = map[lineId]
    override fun put(lineId: Long, keys: KeySet) { map[lineId] = keys }
    override fun clear() = map.clear()
}
