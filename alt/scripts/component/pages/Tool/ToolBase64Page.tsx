/// <reference lib="esnext.typedarrays" />

import {
	Alert,
	Box,
	FormControl,
	FormControlLabel,
	FormHelperText,
	FormLabel,
	Radio,
	RadioGroup,
	Stack,
	Typography,
} from "@mui/material";
import { useState } from "react";
import type { JSX } from "react/jsx-runtime";
import { Controller, useForm } from "react-hook-form";
import { CopyButton } from "../../CopyButton";
import { DefaultEditor } from "../../DefaultEditor";
import {
	DescriptionDetail,
	DescriptionList,
	DescriptionTerm,
} from "../../Description";
import { FillSubmitButton } from "../../FillButton";
import { DefaultPage } from "../DefaultPage";

interface ToolBase64Form {
	input: string;
	kind: "encode" | "decode";
}

export function ToolBase64Page(): JSX.Element {
	const {
		control,
		handleSubmit,
		setError,
		formState: { errors },
	} = useForm<ToolBase64Form>({
		defaultValues: { input: "", kind: "encode" },
		reValidateMode: "onSubmit",
		shouldFocusError: false,
	});
	const [result, setResult] = useState<string | undefined>();

	function processBase64({ input, kind }: ToolBase64Form): void {
		if (kind === "encode") {
			const bytes = new TextEncoder().encode(input.trim());
			setResult(bytes.toBase64());
			return;
		}

		let bytes: Uint8Array;
		try {
			bytes = Uint8Array.fromBase64(input.trim());
		} catch (error) {
			if (!(error instanceof SyntaxError)) {
				throw error;
			}
			setError("input", {
				type: "validate",
				message: "Base64形式が正しくありません",
			});
			return;
		}
		try {
			setResult(
				new TextDecoder("utf-8", {
					fatal: true,
					ignoreBOM: true,
				}).decode(bytes),
			);
		} catch (error) {
			if (!(error instanceof TypeError)) {
				throw error;
			}
			setError("input", {
				type: "validate",
				message: "UTF-8としてデコードできません",
			});
		}
	}

	return (
		<DefaultPage>
			<Alert severity="info">本処理はクライアント完結。</Alert>

			<Stack spacing={2}>
				<Box
					component="form"
					onSubmit={(event) => {
						setResult(undefined);
						return handleSubmit(processBase64)(event);
					}}
				>
					<Stack spacing={2}>
						<DescriptionList
							sx={{
								display: "flex",
								flexDirection: "column",
								gap: 2,
								m: 0,
							}}
						>
							<FormControl error={Boolean(errors.input)}>
								<DescriptionTerm>
									<FormLabel id="tool-base64-input-label">
										input
									</FormLabel>
								</DescriptionTerm>
								<DescriptionDetail sx={{ m: 0 }}>
									<Controller
										name="input"
										control={control}
										rules={{
											validate: (value) =>
												Boolean(value.trim()) ||
												"未入力です",
										}}
										render={({ field }) => (
											<DefaultEditor
												height="20vh"
												language="plaintext"
												value={field.value}
												onChange={(value) =>
													field.onChange(value ?? "")
												}
											/>
										)}
									/>
									{errors.input && (
										<FormHelperText role="alert">
											{errors.input.message}
										</FormHelperText>
									)}
								</DescriptionDetail>
							</FormControl>
							<FormControl>
								<DescriptionTerm>
									<FormLabel id="tool-base64-kind-label">
										type
									</FormLabel>
								</DescriptionTerm>
								<DescriptionDetail sx={{ m: 0 }}>
									<Controller
										name="kind"
										control={control}
										render={({ field }) => (
											<RadioGroup
												row
												name="tool_base64_kind"
												aria-labelledby="tool-base64-kind-label"
												value={field.value}
												onBlur={field.onBlur}
												onChange={(_, value) =>
													field.onChange(value)
												}
											>
												<FormControlLabel
													value="encode"
													control={<Radio />}
													label="エンコード(あ => 44GC)"
												/>
												<FormControlLabel
													value="decode"
													control={<Radio />}
													label="デコード(44GC => あ)"
												/>
											</RadioGroup>
										)}
									/>
								</DescriptionDetail>
							</FormControl>
						</DescriptionList>
						<Box>
							<FillSubmitButton>submit</FillSubmitButton>
						</Box>
					</Stack>
				</Box>
				{result !== undefined && (
					<Stack spacing={1}>
						<Stack
							direction="row"
							spacing={1}
							sx={{ alignItems: "center" }}
						>
							<Typography component="h2" variant="h6">
								結果
							</Typography>
							<CopyButton content={result} />
						</Stack>
						<DefaultEditor
							height="20vh"
							language="plaintext"
							value={result}
							options={{
								ariaLabel: "結果",
								readOnly: true,
								domReadOnly: true,
							}}
						/>
					</Stack>
				)}
			</Stack>
		</DefaultPage>
	);
}
