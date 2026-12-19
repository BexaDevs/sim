package com.bexaplus.simping.system

import android.content.Context
import android.content.pm.ServiceInfo
import android.os.Build
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.ExistingWorkPolicy
import androidx.work.ForegroundInfo
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.OutOfQuotaPolicy
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.bexaplus.simping.api.UnauthorizedException
import java.util.concurrent.TimeUnit

object Work {
    private val online = Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build()

    /** Send the queue now (expedited); retried with backoff until it is empty. */
    fun upload(context: Context) {
        WorkManager.getInstance(context).enqueueUniqueWork(
            "upload",
            ExistingWorkPolicy.APPEND_OR_REPLACE,
            OneTimeWorkRequestBuilder<UploadWorker>()
                .setConstraints(online)
                .setExpedited(OutOfQuotaPolicy.RUN_AS_NON_EXPEDITED_WORK_REQUEST)
                .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 10, TimeUnit.SECONDS)
                .build(),
        )
    }

    fun schedule(context: Context) {
        WorkManager.getInstance(context).enqueueUniquePeriodicWork(
            "heartbeat",
            ExistingPeriodicWorkPolicy.UPDATE,
            PeriodicWorkRequestBuilder<HeartbeatWorker>(15, TimeUnit.MINUTES).setConstraints(online).build(),
        )
        WorkManager.getInstance(context).enqueueUniqueWork(
            "heartbeat-now", ExistingWorkPolicy.REPLACE,
            OneTimeWorkRequestBuilder<HeartbeatWorker>().setConstraints(online).build(),
        )
        upload(context)
    }
}

class UploadWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        val graph = Graph.get(applicationContext)
        if (!graph.session.isPaired) return Result.success()
        val r = graph.relay.drain()
        if (r.unpaired) {
            graph.unpair()
            Notifications.unpaired(applicationContext)
            return Result.success()
        }
        if (r.sent > 0) graph.session.lastUploadAt = System.currentTimeMillis()
        return if (r.kept > 0 && runAttemptCount < 30) Result.retry() else Result.success()
    }

    override suspend fun getForegroundInfo(): ForegroundInfo {
        val n = Notifications.uploading(applicationContext)
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.UPSIDE_DOWN_CAKE) {
            ForegroundInfo(Notifications.UPLOAD_ID, n, ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE)
        } else {
            ForegroundInfo(Notifications.UPLOAD_ID, n)
        }
    }
}

class HeartbeatWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        val graph = Graph.get(applicationContext)
        if (!graph.session.isPaired) return Result.success()
        return try {
            val sims = DeviceState.sims(applicationContext)
            val signature = sims.sortedBy { it.subscriptionId }.joinToString(";") { "${it.subscriptionId}:${it.slotIndex}" }
            if (sims.isNotEmpty() && signature != graph.session.simsSignature) {
                graph.lines.update(graph.api.syncSims(sims))
                graph.session.simsSignature = signature
            }
            val r = graph.api.heartbeat(HeartbeatBody.from(DeviceState.read(applicationContext)))
            graph.lines.update(r.lines)
            graph.session.latestAppVersion = r.latestAppVersion
            graph.session.apkUrl = r.apkUrl
            RelayService.start(applicationContext) // revive the service if the system killed it
            Result.success()
        } catch (e: UnauthorizedException) {
            graph.unpair()
            Notifications.unpaired(applicationContext)
            Result.success()
        } catch (e: Exception) {
            Result.retry()
        }
    }
}
