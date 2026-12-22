package com.bexaplus.simping.ui

import android.Manifest
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.text.format.DateUtils
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.unit.dp
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LocalLifecycleOwner
import androidx.lifecycle.repeatOnLifecycle
import com.bexaplus.simping.BuildConfig
import com.bexaplus.simping.R
import com.bexaplus.simping.api.PairRejected
import com.bexaplus.simping.api.PairResult
import com.bexaplus.simping.system.DeviceState
import com.bexaplus.simping.system.Graph
import com.bexaplus.simping.system.RelayService
import com.bexaplus.simping.system.Work
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.safeDrawing
import androidx.compose.foundation.layout.windowInsetsPadding
import kotlinx.coroutines.launch

@Composable
fun SimPingApp(graph: Graph) {
    var paired by remember { mutableStateOf(graph.session.isPaired) }
    val context = LocalContext.current
    // Android 16 draws edge to edge: keep content clear of the status and navigation bars.
    Column(
        Modifier.fillMaxSize().windowInsetsPadding(WindowInsets.safeDrawing).verticalScroll(rememberScrollState()).padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text("SimPing", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
        if (paired) StatusScreen(graph) { paired = false } else PairScreen(graph) { paired = true }
        TextButton(onClick = { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(BuildConfig.PRIVACY_URL))) }) {
            Text(stringResource(R.string.privacy_policy))
        }
    }
}

private val pairPermissions = buildList {
    add(Manifest.permission.RECEIVE_SMS)
    add(Manifest.permission.READ_PHONE_STATE)
    if (Build.VERSION.SDK_INT >= 33) add(Manifest.permission.POST_NOTIFICATIONS)
}.toTypedArray()

@Composable
private fun PairScreen(graph: Graph, onPaired: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var code by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var pending by remember { mutableStateOf<PairResult?>(null) }

    fun submit(raw: String) {
        val parsed = PairUri.parse(raw, BuildConfig.SERVER_HOST)
        if (parsed.isFailure) {
            error = context.getString(if (raw.startsWith("simping:", true)) R.string.pair_foreign_qr else R.string.pair_bad_code)
            return
        }
        busy = true
        error = null
        scope.launch {
            try {
                pending = graph.api.pair(parsed.getOrThrow(), "${Build.MANUFACTURER} ${Build.MODEL}".take(100), BuildConfig.VERSION_NAME, DeviceState.sims(context))
            } catch (e: PairRejected) {
                error = context.getString(R.string.pair_rejected)
            } catch (e: Exception) {
                error = context.getString(R.string.error_network)
            } finally {
                busy = false
            }
        }
    }

    val permissions = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { submit(code) }
    // Google Play "prominent disclosure": say what is collected and why before the system permission prompt.
    var disclose by remember { mutableStateOf(false) }
    val scanner = rememberLauncherForActivityResult(ScanContract()) { result ->
        result.contents?.let { code = it; disclose = true }
    }
    if (disclose) {
        AlertDialog(
            onDismissRequest = { disclose = false },
            title = { Text(stringResource(R.string.disclosure_title)) },
            text = { Text(stringResource(R.string.disclosure_text)) },
            confirmButton = { TextButton(onClick = { disclose = false; permissions.launch(pairPermissions) }) { Text(stringResource(R.string.disclosure_accept)) } },
            dismissButton = { TextButton(onClick = { disclose = false }) { Text(stringResource(R.string.disclosure_decline)) } },
        )
    }

    Text(stringResource(R.string.pair_title), style = MaterialTheme.typography.titleLarge)
    Text(stringResource(R.string.pair_explain))
    Button(onClick = {
        scanner.launch(ScanOptions().setDesiredBarcodeFormats(ScanOptions.QR_CODE).setBeepEnabled(false).setOrientationLocked(false).setPrompt(context.getString(R.string.pair_scan_prompt)))
    }, enabled = !busy, modifier = Modifier.fillMaxWidth()) { Text(stringResource(R.string.pair_scan)) }
    Text(stringResource(R.string.pair_or_type), color = Color.Gray)
    OutlinedTextField(
        value = code,
        onValueChange = { code = it.take(80) },
        label = { Text(stringResource(R.string.pair_code)) },
        singleLine = true,
        keyboardOptions = KeyboardOptions(capitalization = KeyboardCapitalization.Characters),
        modifier = Modifier.fillMaxWidth(),
    )
    Button(onClick = { disclose = true }, enabled = !busy && code.isNotBlank(), modifier = Modifier.fillMaxWidth()) {
        Text(if (busy) "…" else stringResource(R.string.pair_link))
    }
    error?.let { Text(it, color = MaterialTheme.colorScheme.error) }

    pending?.let { result ->
        // Show whose account this phone will forward to before anything is saved (anti-spying, spec §4.4).
        AlertDialog(
            onDismissRequest = { pending = null },
            title = { Text(stringResource(R.string.pair_confirm_title)) },
            text = { Text(stringResource(R.string.pair_confirm_text, result.accountEmail)) },
            confirmButton = {
                TextButton(onClick = {
                    graph.session.save(result.token, result.accountEmail)
                    graph.lines.update(result.lines)
                    pending = null
                    Work.schedule(context)
                    RelayService.start(context)
                    onPaired()
                }) { Text(stringResource(R.string.pair_confirm_yes)) }
            },
            dismissButton = { TextButton(onClick = { pending = null }) { Text(stringResource(R.string.cancel)) } },
        )
    }
}

@Composable
private fun StatusScreen(graph: Graph, onUnpaired: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var tick by remember { mutableIntStateOf(0) }
    var confirmUnpair by remember { mutableStateOf(false) }
    val lifecycle = LocalLifecycleOwner.current.lifecycle
    LaunchedEffect(Unit) {
        // Re-check permissions and status whenever the user comes back from Settings.
        lifecycle.repeatOnLifecycle(Lifecycle.State.RESUMED) {
            if (!graph.session.isPaired) onUnpaired() else { Work.schedule(context); RelayService.start(context) }
            tick++
        }
    }
    val permissionLauncher = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { tick++ }
    @Suppress("UNUSED_EXPRESSION") tick

    Text(stringResource(R.string.status_forwarding_to, graph.session.accountEmail))

    if (!BuildConfig.PLAY_BUILD && isNewerVersion(graph.session.latestAppVersion, BuildConfig.VERSION_NAME) && graph.session.apkUrl?.startsWith(BuildConfig.SERVER_URL + "/") == true) {
        Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text(stringResource(R.string.update_available, graph.session.latestAppVersion.orEmpty()), fontWeight = FontWeight.SemiBold)
                Button(onClick = { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(graph.session.apkUrl))) }) { Text(stringResource(R.string.update_download)) }
            }
        }
    }

    Text(stringResource(R.string.status_lines), style = MaterialTheme.typography.titleMedium)
    val lines = graph.lines.all()
    if (lines.isEmpty()) Text(stringResource(R.string.status_no_lines), color = Color.Gray)
    lines.forEach { line ->
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp).fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(line.label ?: line.carrier ?: "SIM ${line.slotIndex + 1}", fontWeight = FontWeight.SemiBold)
                val active = line.status == "active"
                Text(stringResource(if (active) R.string.line_active else R.string.line_inactive), color = if (active) Color(0xFF047857) else MaterialTheme.colorScheme.error)
            }
        }
    }
    val last = graph.session.lastUploadAt
    Text(
        if (last > 0) stringResource(R.string.status_last_sent, DateUtils.getRelativeTimeSpanString(last).toString()) else stringResource(R.string.status_nothing_sent),
        color = Color.Gray,
    )

    Text(stringResource(R.string.setup_title), style = MaterialTheme.typography.titleMedium)
    ChecklistRow(stringResource(R.string.setup_sms), DeviceState.granted(context, Manifest.permission.RECEIVE_SMS)) { permissionLauncher.launch(pairPermissions) }
    ChecklistRow(stringResource(R.string.setup_phone), DeviceState.granted(context, Manifest.permission.READ_PHONE_STATE)) { permissionLauncher.launch(pairPermissions) }
    if (Build.VERSION.SDK_INT >= 33) {
        ChecklistRow(stringResource(R.string.setup_notifications), DeviceState.granted(context, Manifest.permission.POST_NOTIFICATIONS)) { permissionLauncher.launch(pairPermissions) }
    }
    ChecklistRow(stringResource(R.string.setup_battery), OemAutostart.batteryExempt(context)) { OemAutostart.askBatteryExemption(context) }
    if (OemAutostart.needed) {
        Text(stringResource(R.string.setup_autostart_explain), color = Color.Gray)
        OutlinedButton(onClick = { OemAutostart.open(context) }, modifier = Modifier.fillMaxWidth()) { Text(stringResource(R.string.setup_autostart)) }
    }

    Spacer(Modifier.height(24.dp))
    OutlinedButton(onClick = { confirmUnpair = true }, modifier = Modifier.fillMaxWidth()) { Text(stringResource(R.string.unpair)) }
    if (confirmUnpair) {
        AlertDialog(
            onDismissRequest = { confirmUnpair = false },
            title = { Text(stringResource(R.string.unpair)) },
            text = { Text(stringResource(R.string.unpair_confirm)) },
            confirmButton = {
                TextButton(onClick = {
                    confirmUnpair = false
                    scope.launch { graph.unpair(); onUnpaired() }
                }) { Text(stringResource(R.string.unpair)) }
            },
            dismissButton = { TextButton(onClick = { confirmUnpair = false }) { Text(stringResource(R.string.cancel)) } },
        )
    }
}

@Composable
private fun ChecklistRow(label: String, ok: Boolean, fix: () -> Unit) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text((if (ok) "✅ " else "⚠️ ") + label, modifier = Modifier.weight(1f))
        if (!ok) TextButton(onClick = fix) { Text(stringResource(R.string.setup_fix)) }
    }
}
