import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../app/theme.dart';

class TableText extends StatelessWidget {
  const TableText(
    this.text, {
    super.key,
    this.bold = false,
    this.color,
    this.size = 13,
    this.align = TextAlign.start,
    this.tabular = false,
    this.maxLines = 2,
  });

  final String text;
  final bool bold;
  final Color? color;
  final double size;
  final TextAlign align;
  final bool tabular;
  final int maxLines;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      textAlign: align,
      maxLines: maxLines,
      overflow: TextOverflow.ellipsis,
      style: TextStyle(
        fontSize: size,
        fontWeight: bold ? FontWeight.w800 : FontWeight.w600,
        color: color ?? AppTheme.ink,
        height: 1.35,
        fontFeatures: tabular ? AppTheme.tabularFigures : null,
      ),
    );
  }
}

/// Neo-brutalist data table for wide web layouts with horizontal fallback.
class BrutalTable extends StatelessWidget {
  const BrutalTable({
    super.key,
    required this.columns,
    required this.rows,
    this.flex,
    this.onRowTap,
    this.minWidth = 720,
  });

  final List<String> columns;
  final List<List<Widget>> rows;
  final List<int>? flex;
  final void Function(int index)? onRowTap;
  final double minWidth;

  @override
  Widget build(BuildContext context) {
    final columnFlex =
        flex ?? List<int>.filled(columns.length, 1, growable: false);

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Container(
        clipBehavior: Clip.antiAlias,
        decoration: AppTheme.cardDecoration(),
        child: Material(
          color: Colors.transparent,
          child: LayoutBuilder(
            builder: (context, constraints) {
              final width = math.max(constraints.maxWidth, minWidth);
              return SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: SizedBox(
                  width: width,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Container(
                        color: AppTheme.surfaceAlt,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 12,
                        ),
                        child: Row(
                          children: [
                            for (var i = 0; i < columns.length; i++)
                              Expanded(
                                flex: columnFlex[i],
                                child: Padding(
                                  padding: const EdgeInsets.only(right: 12),
                                  child: Text(
                                    columns[i].toUpperCase(),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: AppTheme.typeEyebrow.copyWith(
                                      color: AppTheme.muted,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                      const Divider(height: 1, color: AppTheme.ink),
                      for (var rowIndex = 0; rowIndex < rows.length; rowIndex++)
                        ..._buildRow(rowIndex, columnFlex),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ),
    );
  }

  List<Widget> _buildRow(int index, List<int> columnFlex) {
    final cells = rows[index];
    final content = Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          for (var i = 0; i < cells.length; i++)
            Expanded(
              flex: columnFlex[i],
              child: Padding(
                padding: const EdgeInsets.only(right: 12),
                child: cells[i],
              ),
            ),
        ],
      ),
    );

    return [
      if (onRowTap != null)
        Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: () => onRowTap!(index),
            hoverColor: AppTheme.limeTint,
            child: content,
          ),
        )
      else
        content,
      if (index != rows.length - 1)
        const Divider(height: 1, color: AppTheme.border),
    ];
  }
}
